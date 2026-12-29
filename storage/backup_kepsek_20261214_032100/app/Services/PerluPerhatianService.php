<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PerluPerhatianService
{
    public function __construct(
        protected KepatuhanLogbookService $kepatuhanService
    ) {}

    /**
     * Daftar siswa perlu perhatian sesuai PRD L5, K2, dan U2:
     * 1. Check-in hari ini (`absensis`): status sakit/izin/alpa, kondisi kurang_sehat/ada_kendala, atau ada_kendala = 1 (K2)
     * 2. Tidak check-in selama >= N hari kerja berturut-turut (K2)
     * 3. Tidak mengisi logbook (`jurnals`) selama >= batas_hari_tidak_isi hari kerja berturut-turut (L5)
     * 4. Pelanggaran (`dudi_feedback` kategori 'pelanggaran') yang belum selesai atau tingkat 'berat' (K2, U2)
     */
    public function getDaftarPerluPerhatian(object $periode, int $batasHariTanpaCheckin = 2): Collection
    {
        $batasHariTanpaLogbook = max(1, (int) ($periode->batas_hari_tidak_isi ?? 2));
        $today = Carbon::today()->toDateString();

        $penempatanList = DB::table('penempatans')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->leftJoin('dudis', 'dudis.id', '=', 'penempatans.dudi_id')
            ->leftJoin('gurus', 'gurus.id', '=', 'siswas.guru_id')
            ->where('penempatans.periode_pkl_id', $periode->id)
            ->whereIn('penempatans.status', KepatuhanLogbookService::STATUS_DISETUJUI)
            ->select([
                'penempatans.id as penempatan_id',
                'siswas.id as siswa_id',
                'siswas.nis',
                'siswas.nama as nama_siswa',
                'siswas.kelas',
                'siswas.jurusan as nama_jurusan',
                'dudis.nama_dudi as nama_mitra',
                'gurus.nama as nama_guru',
            ])
            ->get();

        if ($penempatanList->isEmpty()) {
            return collect();
        }

        $siswaIds = $penempatanList->pluck('siswa_id')->unique()->all();

        // 1. Check-in hari ini (case-insensitive)
        $absensiHariIni = DB::table('absensis')
            ->whereIn('siswa_id', $siswaIds)
            ->where('tanggal', $today)
            ->where(function ($q) {
                $q->whereRaw("LOWER(COALESCE(status, '')) IN ('sakit', 'izin', 'alpha', 'alpa')")
                  ->orWhereRaw("LOWER(COALESCE(kondisi, '')) IN ('kurang_sehat', 'kurang sehat', 'ada_kendala', 'ada kendala')")
                  ->orWhere('ada_kendala', true);
            })
            ->get()
            ->keyBy('siswa_id');

        $hariKerjaBerjalan = $this->kepatuhanService->getHariKerjaBerjalan($periode);
        $hariKerjaCekCheckin = array_slice($hariKerjaBerjalan, -$batasHariTanpaCheckin);
        $hariKerjaCekLogbook = array_slice($hariKerjaBerjalan, -$batasHariTanpaLogbook);

        // 2. Tidak check-in beberapa hari kerja berturut-turut (K2)
        $absensiTerakhirMap = collect();
        if (count($hariKerjaCekCheckin) >= $batasHariTanpaCheckin) {
            $absensiTerakhirMap = DB::table('absensis')
                ->whereIn('siswa_id', $siswaIds)
                ->whereIn('tanggal', $hariKerjaCekCheckin)
                ->get()
                ->groupBy('siswa_id');
        }

        // 3. Tidak mengisi logbook beberapa hari kerja berturut-turut (L5)
        $jurnalTerakhirMap = collect();
        if (count($hariKerjaCekLogbook) >= $batasHariTanpaLogbook) {
            $jurnalTerakhirMap = DB::table('jurnals')
                ->whereIn('siswa_id', $siswaIds)
                ->whereIn('tanggal', $hariKerjaCekLogbook)
                ->where(function ($q) {
                    $q->where('is_draft', false)->orWhereNull('is_draft');
                })
                ->whereRaw("LOWER(COALESCE(status, '')) != 'draf'")
                ->get()
                ->groupBy('siswa_id');
        }

        // 4. Pelanggaran belum ditindaklanjuti atau berat (K2, U2)
        $pelanggaranMap = DB::table('dudi_feedback')
            ->whereIn('siswa_id', $siswaIds)
            ->whereRaw("LOWER(COALESCE(kategori, '')) = 'pelanggaran'")
            ->where(function ($q) {
                $q->whereRaw("LOWER(COALESCE(status, '')) != 'selesai'")
                  ->orWhereRaw("LOWER(COALESCE(tingkat, '')) = 'berat'");
            })
            ->orderByDesc('id')
            ->get()
            ->groupBy('siswa_id');

        $hasil = collect();

        foreach ($penempatanList as $item) {
            $sid = $item->siswa_id;
            $alasan = [];
            $skor = 0;

            if ($absensiHariIni->has($sid)) {
                $ab = $absensiHariIni->get($sid);
                $kondisiLower = strtolower(trim((string) ($ab->kondisi ?? '')));
                $statusLower  = strtolower(trim((string) ($ab->status ?? '')));

                if (in_array($kondisiLower, ['ada_kendala', 'ada kendala'], true) || ! empty($ab->ada_kendala)) {
                    $alasan[] = [
                        'label' => 'Ada Kendala Hari Ini' . ($ab->catatan ? ': ' . $ab->catatan : ''),
                        'warna' => 'red',
                    ];
                    $skor += 30;
                }
                if (in_array($kondisiLower, ['kurang_sehat', 'kurang sehat'], true)) {
                    $alasan[] = ['label' => 'Kurang Sehat Hari Ini', 'warna' => 'amber'];
                    $skor += 20;
                }
                if (in_array($statusLower, ['sakit', 'izin', 'alpha', 'alpa'], true)) {
                    $alasan[] = ['label' => ucfirst($statusLower) . ' Hari Ini', 'warna' => 'amber'];
                    $skor += 15;
                }
            }

            if (count($hariKerjaCekCheckin) >= $batasHariTanpaCheckin) {
                if (($absensiTerakhirMap->get($sid) ?? collect())->isEmpty()) {
                    $alasan[] = ['label' => "Tidak Check-in {$batasHariTanpaCheckin} Hari Kerja", 'warna' => 'orange'];
                    $skor += 25;
                }
            }

            if (count($hariKerjaCekLogbook) >= $batasHariTanpaLogbook) {
                if (($jurnalTerakhirMap->get($sid) ?? collect())->isEmpty()) {
                    $alasan[] = ['label' => "Tidak Isi Logbook {$batasHariTanpaLogbook} Hari Kerja", 'warna' => 'orange'];
                    $skor += 25;
                }
            }

            if ($pelanggaranMap->has($sid)) {
                $listPel = $pelanggaranMap->get($sid);
                $adaBerat = $listPel->contains(fn ($p) => strtolower((string) ($p->tingkat ?? '')) === 'berat');
                if ($adaBerat) {
                    $alasan[] = ['label' => 'Pelanggaran Tingkat Berat', 'warna' => 'red'];
                    $skor += 50;
                }
                $belumSelesai = $listPel->filter(fn ($p) => strtolower((string) ($p->status ?? '')) !== 'selesai')->count();
                if ($belumSelesai > 0) {
                    $alasan[] = ['label' => "{$belumSelesai} Pelanggaran Belum Selesai", 'warna' => 'red'];
                    $skor += 35;
                }
            }

            if (! empty($alasan)) {
                $item->alasan = $alasan;
                $item->prioritas_skor = $skor;
                $hasil->push($item);
            }
        }

        return $hasil->sortByDesc('prioritas_skor')->values();
    }
}

<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KepatuhanLogbookService
{
    public const STATUS_DISETUJUI = ['disetujui', 'disetujui_kepsek', 'disetujui_dan_terkunci'];

    /**
     * Menghitung daftar tanggal hari kerja berjalan pada periode PKL
     * (tanggal_mulai s.d. min(hari ini, tanggal_selesai)),
     * mengecualikan akhir pekan (Sabtu & Minggu) serta tabel hari_libur jika ada.
     */
    public function getHariKerjaBerjalan(object $periode, ?Carbon $asOf = null): array
    {
        if (empty($periode->tanggal_mulai) || empty($periode->tanggal_selesai)) {
            return [];
        }

        $today = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $mulai = Carbon::parse($periode->tanggal_mulai)->startOfDay();
        $selesai = Carbon::parse($periode->tanggal_selesai)->startOfDay();

        if ($today->lt($mulai)) {
            return [];
        }

        $batasAkhir = $today->lt($selesai) ? $today : $selesai;

        $tanggalLibur = [];
        if (Schema::hasTable('hari_libur')) {
            $tanggalLibur = DB::table('hari_libur')
                ->whereBetween('tanggal', [$mulai->toDateString(), $batasAkhir->toDateString()])
                ->pluck('tanggal')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->all();
        }

        $hariKerja = [];
        foreach (CarbonPeriod::create($mulai, $batasAkhir) as $date) {
            if ($date->isWeekend() || in_array($date->toDateString(), $tanggalLibur, true)) {
                continue;
            }
            $hariKerja[] = $date->toDateString();
        }

        return $hariKerja;
    }

    /**
     * Menghitung kepatuhan logbook (tabel `jurnals`) sebagai:
     * Total Logbook Terkirim / Total Hari Kerja Seharusnya * 100 (PRD 5.8 & Saran #3).
     * Siswa yang tidak mengisi sama sekali tetap ikut terhitung dalam penyebut.
     */
    public function hitungKepatuhanPeriode(object $periode): array
    {
        $hariKerja = $this->getHariKerjaBerjalan($periode);
        $jumlahHariKerja = count($hariKerja);

        $siswaAktifIds = DB::table('penempatans')
            ->where('periode_pkl_id', $periode->id)
            ->whereIn('status', self::STATUS_DISETUJUI)
            ->pluck('siswa_id')
            ->unique();

        $jumlahSiswaAktif = $siswaAktifIds->count();
        $totalSeharusnya = $jumlahSiswaAktif * $jumlahHariKerja;

        if ($totalSeharusnya === 0 || empty($hariKerja)) {
            return [
                'persentase_kepatuhan' => 0.0,
                'persentase_disahkan'  => 0.0,
                'total_seharusnya'     => 0,
                'total_terkirim'       => 0,
                'total_tepat_waktu'    => 0,
                'total_terlambat'      => 0,
                'total_disahkan'       => 0,
                'total_belum_diisi'    => 0,
                'jumlah_hari_kerja'    => $jumlahHariKerja,
                'jumlah_siswa_aktif'   => $jumlahSiswaAktif,
            ];
        }

        $jurnalQuery = DB::table('jurnals')
            ->whereIn('siswa_id', $siswaAktifIds)
            ->whereIn('tanggal', $hariKerja)
            ->where(function ($q) {
                $q->where('is_draft', false)->orWhereNull('is_draft');
            })
            ->whereRaw("LOWER(COALESCE(status, '')) != 'draf'");

        $totalTerkirim   = (clone $jurnalQuery)->count();
        $totalTerlambat  = (clone $jurnalQuery)->where('terlambat', true)->count();
        $totalTepatWaktu = max(0, $totalTerkirim - $totalTerlambat);
        $totalDisahkan   = (clone $jurnalQuery)->whereRaw("LOWER(COALESCE(status, '')) = 'disahkan'")->count();
        $totalBelumDiisi = max(0, $totalSeharusnya - $totalTerkirim);

        return [
            'persentase_kepatuhan' => round(($totalTerkirim / $totalSeharusnya) * 100, 1),
            'persentase_disahkan'  => round(($totalDisahkan / $totalSeharusnya) * 100, 1),
            'total_seharusnya'     => $totalSeharusnya,
            'total_terkirim'       => $totalTerkirim,
            'total_tepat_waktu'    => $totalTepatWaktu,
            'total_terlambat'      => $totalTerlambat,
            'total_disahkan'       => $totalDisahkan,
            'total_belum_diisi'    => $totalBelumDiisi,
            'jumlah_hari_kerja'    => $jumlahHariKerja,
            'jumlah_siswa_aktif'   => $jumlahSiswaAktif,
        ];
    }

    /**
     * Menghitung tren mingguan kepatuhan logbook (`jurnals`) dan kehadiran (`absensis`)
     * per jurusan (PRD 5.8 - P2).
     */
    public function hitungTrenMingguan(object $periode, ?string $namaJurusan = null, int $jumlahMinggu = 8): array
    {
        $hariKerja = $this->getHariKerjaBerjalan($periode);
        if (empty($hariKerja)) {
            return ['labels' => [], 'logbook' => [], 'kehadiran' => []];
        }

        $siswaQuery = DB::table('penempatans')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->where('penempatans.periode_pkl_id', $periode->id)
            ->whereIn('penempatans.status', self::STATUS_DISETUJUI);

        if ($namaJurusan) {
            $siswaQuery->where('siswas.jurusan', $namaJurusan);
        }

        $siswaIds = $siswaQuery->pluck('siswas.id')->unique();
        $jumlahSiswa = $siswaIds->count();

        if ($jumlahSiswa === 0) {
            return ['labels' => [], 'logbook' => [], 'kehadiran' => []];
        }

        $mingguan = [];
        foreach ($hariKerja as $tgl) {
            $weekKey = Carbon::parse($tgl)->startOfWeek(Carbon::MONDAY)->toDateString();
            $mingguan[$weekKey][] = $tgl;
        }
        $mingguan = array_slice($mingguan, -$jumlahMinggu, $jumlahMinggu, true);

        $labels = [];
        $dataLogbook = [];
        $dataKehadiran = [];

        foreach ($mingguan as $weekStart => $tanggalMingguIni) {
            $pembagi = $jumlahSiswa * count($tanggalMingguIni);

            $jmlLogbook = DB::table('jurnals')
                ->whereIn('siswa_id', $siswaIds)
                ->whereIn('tanggal', $tanggalMingguIni)
                ->where(function ($q) {
                    $q->where('is_draft', false)->orWhereNull('is_draft');
                })
                ->whereRaw("LOWER(COALESCE(status, '')) != 'draf'")
                ->count();

            $jmlHadir = DB::table('absensis')
                ->whereIn('siswa_id', $siswaIds)
                ->whereIn('tanggal', $tanggalMingguIni)
                ->whereRaw("LOWER(COALESCE(status, '')) = 'hadir'")
                ->count();

            $labels[] = Carbon::parse($weekStart)->format('d M') . ' - ' . Carbon::parse(end($tanggalMingguIni))->format('d M');
            $dataLogbook[] = $pembagi > 0 ? round(($jmlLogbook / $pembagi) * 100, 1) : 0;
            $dataKehadiran[] = $pembagi > 0 ? round(($jmlHadir / $pembagi) * 100, 1) : 0;
        }

        return [
            'labels'    => $labels,
            'logbook'   => $dataLogbook,
            'kehadiran' => $dataKehadiran,
        ];
    }
}

<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Services\KepatuhanLogbookService;
use App\Services\PerluPerhatianService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(
        protected KepatuhanLogbookService $kepatuhanService,
        protected PerluPerhatianService $perluPerhatianService
    ) {}

    public function index(Request $request)
    {
        $daftarPeriode = DB::table('periode_pkl')
            ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'pengajuan' THEN 1 WHEN LOWER(status) = 'persiapan' THEN 2 WHEN LOWER(status) = 'penilaian' THEN 3 ELSE 4 END")
            ->orderByDesc('tanggal_mulai')
            ->get();

        $periodeAktif = $request->filled('periode_id')
            ? $daftarPeriode->firstWhere('id', (int) $request->periode_id)
            : $daftarPeriode->first();

        $jurusanList = Schema::hasTable('jurusan')
            ? DB::table('jurusan')->orderBy('nama_jurusan')->get()
            : DB::table('siswas')->whereNotNull('jurusan')->distinct()->orderBy('jurusan')->get(['jurusan as nama_jurusan'])->map(function ($r, $i) {
                $r->id = $i + 1;
                return $r;
            });

        if (! $periodeAktif) {
            return view('kepsek.dashboard', [
                'daftarPeriode'    => $daftarPeriode,
                'periodeAktif'     => null,
                'jurusanList'      => $jurusanList,
                'statusPenempatan' => ['total_siswa' => 0, 'belum_ditempatkan' => 0, 'menunggu_dudi' => 0, 'menunggu_kepala_sekolah' => 0, 'disetujui' => 0],
                'rekapJurusan'     => collect(),
                'kuotaTotal'       => ['kuota' => 0, 'terisi' => 0, 'sisa' => 0, 'persen' => 0],
                'kuotaPerMitra'    => collect(),
                'kehadiranHariIni' => ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'belum' => 0, 'total' => 0],
                'kepatuhanLogbook' => [],
                'pelanggaranStats' => ['ringan' => 0, 'sedang' => 0, 'berat' => 0, 'baru' => 0],
                'pelanggaranBaru'  => collect(),
                'perluPerhatian'   => collect(),
                'trenData'         => ['labels' => [], 'logbook' => [], 'kehadiran' => []],
                'selectedJurusan'  => null,
            ]);
        }

        $periodeId = $periodeAktif->id;

        // 1. Jumlah siswa per status penempatan (Dibatasi periode - PRD 5.8 & 6.6)
        $rawStatus = DB::table('penempatans')
            ->where('periode_pkl_id', $periodeId)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $jumlahDisetujui = collect(KepatuhanLogbookService::STATUS_DISETUJUI)
            ->sum(fn ($st) => $rawStatus[$st] ?? 0);

        $jumlahMenungguKepsek = ($rawStatus['menunggu_persetujuan'] ?? 0)
            + ($rawStatus['menunggu_kepala_sekolah'] ?? 0)
            + ($rawStatus['menunggu_kepsek'] ?? 0);
        $jumlahMenungguDudi = $rawStatus['menunggu_dudi'] ?? 0;
        $jumlahBelum = ($rawStatus['belum_ditempatkan'] ?? 0) + ($rawStatus['ditolak_dudi'] ?? 0);

        $statusPenempatan = [
            'total_siswa'             => $rawStatus->sum(),
            'belum_ditempatkan'       => $jumlahBelum,
            'menunggu_dudi'           => $jumlahMenungguDudi,
            'menunggu_kepala_sekolah' => $jumlahMenungguKepsek,
            'disetujui'               => $jumlahDisetujui,
        ];

        // 2. Jumlah siswa per jurusan pada periode ini (SEMUA status, bukan hanya disetujui)
        $rekapJurusan = DB::table('penempatans')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->where('penempatans.periode_pkl_id', $periodeId)
            ->whereNotNull('siswas.jurusan')
            ->select([
                'siswas.jurusan as nama',
                DB::raw('COUNT(penempatans.id) as total_peserta'),
                DB::raw("SUM(CASE WHEN penempatans.status IN ('disetujui', 'disetujui_kepsek', 'disetujui_dan_terkunci') THEN 1 ELSE 0 END) as disetujui"),
                DB::raw("SUM(CASE WHEN penempatans.status IN ('menunggu_dudi', 'menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek') THEN 1 ELSE 0 END) as dalam_proses"),
                DB::raw("SUM(CASE WHEN penempatans.status IN ('belum_ditempatkan', 'ditolak_dudi') THEN 1 ELSE 0 END) as belum_ditempatkan"),
            ])
            ->groupBy('siswas.jurusan')
            ->orderBy('siswas.jurusan')
            ->get();

        // 3. Kuota mitra terisi: Total & Rincian per Mitra + per Jurusan
        $kuotaPerMitra = collect();
        if (Schema::hasTable('dudi_kuotas') && Schema::hasTable('dudi_kuota_jurusans') && Schema::hasTable('jurusan')) {
            $kuotaPerMitra = DB::table('dudi_kuotas')
                ->join('dudis', 'dudis.id', '=', 'dudi_kuotas.dudi_id')
                ->join('dudi_kuota_jurusans', 'dudi_kuota_jurusans.dudi_kuota_id', '=', 'dudi_kuotas.id')
                ->join('jurusan', 'jurusan.id', '=', 'dudi_kuota_jurusans.jurusan_id')
                ->leftJoin('siswas', 'siswas.jurusan', '=', 'jurusan.nama_jurusan')
                ->leftJoin('penempatans', function ($join) use ($periodeId) {
                    $join->on('penempatans.dudi_id', '=', 'dudis.id')
                         ->on('penempatans.siswa_id', '=', 'siswas.id')
                         ->where('penempatans.periode_pkl_id', '=', $periodeId)
                         ->whereNotIn('penempatans.status', ['belum_ditempatkan', 'ditolak_dudi']);
                })
                ->where('dudi_kuotas.periode_pkl_id', $periodeId)
                ->select([
                    'dudis.id as mitra_id',
                    'dudis.nama_dudi as nama_mitra',
                    'jurusan.id as jurusan_id',
                    'jurusan.nama_jurusan as nama_jurusan',
                    'dudi_kuota_jurusans.kuota',
                    DB::raw('COUNT(DISTINCT penempatans.id) as terisi'),
                ])
                ->groupBy('dudis.id', 'dudis.nama_dudi', 'jurusan.id', 'jurusan.nama_jurusan', 'dudi_kuota_jurusans.kuota')
                ->orderBy('dudis.nama_dudi')
                ->orderBy('jurusan.nama_jurusan')
                ->get()
                ->map(function ($row) {
                    $row->sisa = max(0, (int) $row->kuota - (int) $row->terisi);
                    $row->persen = $row->kuota > 0 ? round(($row->terisi / $row->kuota) * 100, 1) : 0;
                    return $row;
                });
        } elseif (Schema::hasTable('dudi_kuotas')) {
            $kuotaPerMitra = DB::table('dudi_kuotas')
                ->join('dudis', 'dudis.id', '=', 'dudi_kuotas.dudi_id')
                ->leftJoin('penempatans', function ($join) use ($periodeId) {
                    $join->on('penempatans.dudi_id', '=', 'dudis.id')
                         ->where('penempatans.periode_pkl_id', '=', $periodeId)
                         ->whereNotIn('penempatans.status', ['belum_ditempatkan', 'ditolak_dudi']);
                })
                ->where('dudi_kuotas.periode_pkl_id', $periodeId)
                ->select([
                    'dudis.id as mitra_id',
                    'dudis.nama_dudi as nama_mitra',
                    DB::raw("'Semua Jurusan' as nama_jurusan"),
                    'dudi_kuotas.kuota',
                    DB::raw('COUNT(DISTINCT penempatans.id) as terisi'),
                ])
                ->groupBy('dudis.id', 'dudis.nama_dudi', 'dudi_kuotas.kuota')
                ->orderBy('dudis.nama_dudi')
                ->get()
                ->map(function ($row) {
                    $row->sisa = max(0, (int) $row->kuota - (int) $row->terisi);
                    $row->persen = $row->kuota > 0 ? round(($row->terisi / $row->kuota) * 100, 1) : 0;
                    return $row;
                });
        }

        $totalKuota  = $kuotaPerMitra->sum('kuota');
        $totalTerisi = $kuotaPerMitra->sum('terisi');
        $kuotaTotal  = [
            'kuota'  => $totalKuota,
            'terisi' => $totalTerisi,
            'sisa'   => max(0, $totalKuota - $totalTerisi),
            'persen' => $totalKuota > 0 ? round(($totalTerisi / $totalKuota) * 100, 1) : 0,
        ];

        // 4. Kehadiran hari ini (`absensis`) pada penempatan aktif periode berjalan
        $today = Carbon::today()->toDateString();
        $siswaAktifIds = DB::table('penempatans')
            ->where('periode_pkl_id', $periodeId)
            ->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI)
            ->pluck('siswa_id')
            ->unique();

        $rawCheckin = DB::table('absensis')
            ->whereIn('siswa_id', $siswaAktifIds)
            ->where('tanggal', $today)
            ->selectRaw('LOWER(status) as status_lower, COUNT(*) as total')
            ->groupBy('status_lower')
            ->pluck('total', 'status_lower');

        $totalSiswaAktif = $siswaAktifIds->count();
        $sudahCheckin = $rawCheckin->sum();
        $kehadiranHariIni = [
            'hadir' => $rawCheckin['hadir'] ?? 0,
            'sakit' => $rawCheckin['sakit'] ?? 0,
            'izin'  => $rawCheckin['izin'] ?? 0,
            'belum' => max(0, $totalSiswaAktif - $sudahCheckin),
            'total' => $totalSiswaAktif,
        ];

        // 5. Kepatuhan Logbook (jurnals terkirim / hari kerja seharusnya)
        $kepatuhanLogbook = $this->kepatuhanService->hitungKepatuhanPeriode($periodeAktif);

        // 6. Pelanggaran (`dudi_feedback` kategori 'Pelanggaran') per tingkat + daftar ber-badge "BARU"
        $pelanggaranQuery = DB::table('dudi_feedback')
            ->join('siswas', 'siswas.id', '=', 'dudi_feedback.siswa_id')
            ->join('penempatans', function ($join) use ($periodeId) {
                $join->on('penempatans.siswa_id', '=', 'siswas.id')
                     ->where('penempatans.periode_pkl_id', '=', $periodeId);
            })
            ->join('dudis', 'dudis.id', '=', 'dudi_feedback.dudi_id')
            ->whereRaw("LOWER(COALESCE(dudi_feedback.kategori, '')) = 'pelanggaran'");

        $pelanggaranPerTingkat = (clone $pelanggaranQuery)
            ->selectRaw("LOWER(COALESCE(dudi_feedback.tingkat, 'ringan')) as tingkat_lower, COUNT(DISTINCT dudi_feedback.id) as total")
            ->groupBy('tingkat_lower')
            ->pluck('total', 'tingkat_lower');

        $pelanggaranStats = [
            'ringan' => $pelanggaranPerTingkat['ringan'] ?? 0,
            'sedang' => $pelanggaranPerTingkat['sedang'] ?? 0,
            'berat'  => $pelanggaranPerTingkat['berat'] ?? 0,
            'baru'   => (clone $pelanggaranQuery)->whereRaw("LOWER(COALESCE(dudi_feedback.status, '')) = 'baru'")->distinct('dudi_feedback.id')->count('dudi_feedback.id'),
        ];

        $pelanggaranBaru = (clone $pelanggaranQuery)
            ->select([
                'dudi_feedback.id',
                'siswas.id as siswa_id',
                'penempatans.id as penempatan_id',
                'dudi_feedback.tingkat',
                'dudi_feedback.judul',
                'dudi_feedback.deskripsi as isi',
                'dudi_feedback.status',
                'siswas.nama as nama_siswa',
                'siswas.nis',
                'siswas.jurusan as nama_jurusan',
                'dudis.nama_dudi as nama_mitra',
            ])
            ->distinct()
            ->orderByRaw("CASE WHEN LOWER(COALESCE(dudi_feedback.status, '')) = 'baru' THEN 0 ELSE 1 END")
            ->orderByDesc('dudi_feedback.id')
            ->limit(10)
            ->get();

        // 7. Daftar Siswa Perlu Perhatian (PRD L5, K2, U2)
        $perluPerhatian = $this->perluPerhatianService->getDaftarPerluPerhatian($periodeAktif);

        // 8. Grafik Tren Mingguan (PRD 5.8 - P2)
        $selectedJurusan = $request->input('jurusan');
        $trenData = $this->kepatuhanService->hitungTrenMingguan($periodeAktif, $selectedJurusan ?: null);

        return view('kepsek.dashboard', compact(
            'daftarPeriode',
            'periodeAktif',
            'jurusanList',
            'statusPenempatan',
            'rekapJurusan',
            'kuotaTotal',
            'kuotaPerMitra',
            'kehadiranHariIni',
            'kepatuhanLogbook',
            'pelanggaranStats',
            'pelanggaranBaru',
            'perluPerhatian',
            'trenData',
            'selectedJurusan'
        ));
    }
}

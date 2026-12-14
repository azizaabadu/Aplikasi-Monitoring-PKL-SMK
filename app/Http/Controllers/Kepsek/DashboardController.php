<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Services\KepatuhanLogbookService;
use App\Services\PerluPerhatianService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class DashboardController extends Controller
{
    public function __construct(
        protected KepatuhanLogbookService $kepatuhanService,
        protected PerluPerhatianService $perluPerhatianService
    ) {}

    public function dashboard(Request $request)
    {
        return $this->index($request);
    }

    public function index(Request $request)
    {
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);
        $sekolahAktif = $request->user()?->sekolah ?? DB::table('sekolahs')->where('id', $request->user()?->sekolah_id)->first();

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
                'sekolahAktif'     => $sekolahAktif,
                'jurusanList'      => $jurusanList,
                'statusPenempatan' => ['total_siswa' => 0, 'belum_ditempatkan' => 0, 'menunggu_dudi' => 0, 'menunggu_kepala_sekolah' => 0, 'disetujui' => 0],
                'rekapJurusan'     => collect(),
                'kuotaTotal'       => ['kuota' => 0, 'terisi' => 0, 'sisa' => 0, 'persen' => 0],
                'kuotaPerMitra'    => collect(),
                'kehadiranHariIni' => ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'belum' => 0, 'total' => 0],
                'kepatuhanLogbook' => ['persentase_kepatuhan' => 0, 'total_terkirim' => 0, 'total_seharusnya' => 0, 'total_belum_diisi' => 0],
                'pelanggaranStats' => ['ringan' => 0, 'sedang' => 0, 'berat' => 0, 'baru' => 0],
                'pelanggaranBaru'  => collect(),
                'perluPerhatian'   => collect(),
            ]);
        }

        $periodeId = $periodeAktif->id;

        // 1. Jumlah siswa per status penempatan (Dibatasi periode)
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

        // 2. Ketercapaian penempatan per jurusan pada periode terpilih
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
                        ->whereNotIn('penempatans.status', ['belum_ditempatkan', 'ditolak_dudi', 'ditolak']);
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
                        ->whereNotIn('penempatans.status', ['belum_ditempatkan', 'ditolak_dudi', 'ditolak']);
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

        // 5. Kepatuhan Logbook
        $kepatuhanLogbook = $this->kepatuhanService->hitungKepatuhanPeriode($periodeAktif);

        // 6. Pelanggaran (`dudi_feedback` kategori 'Pelanggaran')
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

        // 7. Daftar Siswa Perlu Perhatian Khusus
        $perluPerhatian = $this->perluPerhatianService->getDaftarPerluPerhatian($periodeAktif);

        return view('kepsek.dashboard', compact(
            'daftarPeriode',
            'periodeAktif',
            'sekolahAktif',
            'jurusanList',
            'statusPenempatan',
            'rekapJurusan',
            'kuotaTotal',
            'kuotaPerMitra',
            'kehadiranHariIni',
            'kepatuhanLogbook',
            'pelanggaranStats',
            'pelanggaranBaru',
            'perluPerhatian'
        ));
    }

    public function penempatan(Request $request)
    {
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);

        $jurusanFilter = $request->query('jurusan', '');
        $statusFilter = $request->query('status', '');

        $jurusanList = Siswa::query()
            ->whereNotNull('jurusan')
            ->where('jurusan', '!=', '')
            ->distinct()
            ->orderBy('jurusan')
            ->pluck('jurusan');

        if (! $periodeAktif) {
            return view('kepsek.penempatan', [
                'periodeAktif'  => null,
                'stats'         => ['total' => 0, 'disetujui' => 0, 'menunggu' => 0],
                'jurusanList'   => $jurusanList,
                'jurusanFilter' => $jurusanFilter,
                'statusFilter'  => $statusFilter,
                'penempatans'   => Penempatan::query()->whereRaw('1 = 0')->paginate(15),
            ]);
        }

        $baseQuery = Penempatan::query()->where('periode_pkl_id', $periodeAktif->id);

        $stats = [
            'total'     => (clone $baseQuery)->count(),
            'disetujui' => (clone $baseQuery)->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI)->count(),
            'menunggu'  => (clone $baseQuery)->whereIn('status', ['menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek'])->count(),
        ];

        $penempatans = Penempatan::with(['siswa.guru', 'dudi'])
            ->where('periode_pkl_id', $periodeAktif->id)
            ->when($jurusanFilter !== '', function ($q) use ($jurusanFilter) {
                $q->whereHas('siswa', fn ($sq) => $sq->where('jurusan', $jurusanFilter));
            })
            ->when($statusFilter !== '', function ($q) use ($statusFilter) {
                if ($statusFilter === 'disetujui') {
                    $q->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI);
                } elseif ($statusFilter === 'menunggu_persetujuan') {
                    $q->whereIn('status', ['menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek']);
                } else {
                    $q->where('status', $statusFilter);
                }
            })
            ->orderByRaw("CASE WHEN status IN ('menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek') THEN 0 WHEN status = 'menunggu_dudi' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('kepsek.penempatan', compact(
            'periodeAktif',
            'stats',
            'jurusanList',
            'jurusanFilter',
            'statusFilter',
            'penempatans'
        ));
    }

    public function setujuiPenempatan(Request $request)
    {
        $action = $request->input('action');
        $now = now();
        $userId = auth()->id();

        $updatePayload = ['status' => 'disetujui'];
        if (Schema::hasColumn('penempatans', 'disetujui_pada')) {
            $updatePayload['disetujui_pada'] = $now;
        }
        if (Schema::hasColumn('penempatans', 'disetujui_oleh')) {
            $updatePayload['disetujui_oleh'] = $userId;
        }

        if ($action === 'single') {
            $request->validate(['penempatan_id' => ['required', 'integer', 'exists:penempatans,id']]);

            $penempatan = Penempatan::findOrFail($request->input('penempatan_id'));
            $penempatan->update($updatePayload);

            return back()->with('status', 'Penempatan siswa berhasil disahkan secara resmi.');
        }

        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);

        if (! $periodeAktif) {
            return back()->with('error', 'Tidak ada periode PKL aktif untuk disahkan.');
        }

        $jumlah = Penempatan::where('periode_pkl_id', $periodeAktif->id)
            ->whereIn('status', ['menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek'])
            ->update($updatePayload);

        return back()->with('status', "Berhasil mengesahkan {$jumlah} penempatan siswa pada periode {$periodeAktif->tahun_ajaran}.");
    }

    public function showSiswa(Request $request, Siswa $siswa)
    {
        $siswa->load(['guru.user', 'dudi']);
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);

        $penempatan = null;
        if ($periodeAktif) {
            $penempatan = Penempatan::with(['dudi', 'histories.user', 'histories.dudiSebelum', 'histories.dudiSesudah'])
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodeAktif->id)
                ->first();
        }

        $jurnals = Jurnal::where('siswa_id', $siswa->id)
            ->when($periodeAktif, fn ($q) => $q->whereBetween('tanggal', [$periodeAktif->tanggal_mulai, $periodeAktif->tanggal_selesai]))
            ->where(fn ($q) => $q->where('is_draft', false)->orWhereNull('is_draft'))
            ->orderByDesc('tanggal')
            ->get();

        $absensis = Absensi::where('siswa_id', $siswa->id)
            ->when($periodeAktif, fn ($q) => $q->whereBetween('tanggal', [$periodeAktif->tanggal_mulai, $periodeAktif->tanggal_selesai]))
            ->orderByDesc('tanggal')
            ->get();

        $feedbacks = DudiFeedback::with('dudi')
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('id')
            ->get();

        $nilaiDirilis = (bool) ($periodeAktif?->nilai_dirilis ?? $periodeAktif?->is_nilai_released ?? false);

        $penilaians = Penilaian::where('siswa_id', $siswa->id)
            ->when($periodeAktif && Schema::hasColumn('penilaians', 'periode_pkl_id'), fn ($q) => $q->where('periode_pkl_id', $periodeAktif->id))
            ->get();

        return view('kepsek.siswa', compact(
            'siswa',
            'periodeAktif',
            'penempatan',
            'jurnals',
            'absensis',
            'feedbacks',
            'nilaiDirilis',
            'penilaians'
        ));
    }

    public function monitoring(Request $request)
    {
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);
        $today = Carbon::today()->toDateString();

        $siswaAktifIds = $periodeAktif
            ? DB::table('penempatans')
                ->where('periode_pkl_id', $periodeAktif->id)
                ->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI)
                ->pluck('siswa_id')
                ->unique()
            : collect();

        $baseQuery = Absensi::with(['siswa.dudi', 'siswa.guru'])
            ->whereDate('tanggal', $today)
            ->when($siswaAktifIds->isNotEmpty(), fn ($q) => $q->whereIn('siswa_id', $siswaAktifIds));

        $allToday = (clone $baseQuery)->get();

        $kendalaList = $allToday->filter(function ($item) {
            $status = strtolower((string) ($item->status ?? ''));
            $kondisi = strtolower((string) ($item->kondisi ?? ''));

            return in_array($status, ['sakit', 'izin', 'alpha', 'alpa'])
                || in_array($kondisi, ['kurang_sehat', 'kurang sehat', 'ada_kendala', 'ada kendala'])
                || ! empty($item->ada_kendala);
        })->values();

        $stats = [
            'total_absen' => $allToday->count(),
            'hadir'       => $allToday->filter(fn ($i) => strtolower((string) $i->status) === 'hadir')->count(),
            'izin'        => $allToday->filter(fn ($i) => strtolower((string) $i->status) === 'izin')->count(),
            'sakit'       => $allToday->filter(fn ($i) => strtolower((string) $i->status) === 'sakit')->count(),
            'kendala'     => $kendalaList->count(),
        ];

        $absensis = (clone $baseQuery)
            ->orderByDesc('jam_masuk')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('kepsek.monitoring', compact(
            'periodeAktif',
            'stats',
            'kendalaList',
            'absensis'
        ));
    }

    public function feedback()
    {
        $feedbacks = DudiFeedback::with(['dudi', 'siswa.user'])
            ->orderByRaw("CASE WHEN LOWER(COALESCE(status, '')) = 'baru' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15);

        return view('kepsek.feedback', compact('feedbacks'));
    }

    public function markSchoolFeedbackRead(DudiFeedback $dudiFeedback)
    {
        $dudiFeedback->update(['status' => 'dibaca']);

        return back()->with('status', 'Masukan untuk sekolah telah ditandai sudah dibaca.');
    }

    public function penilaian(Request $request)
    {
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);
        $jurusanFilter = $request->query('jurusan', '');

        $jurusanList = Siswa::query()
            ->whereNotNull('jurusan')
            ->where('jurusan', '!=', '')
            ->distinct()
            ->orderBy('jurusan')
            ->pluck('jurusan');

        $nilaiDirilis = (bool) ($periodeAktif?->nilai_dirilis ?? $periodeAktif?->is_nilai_released ?? false);

        if (! $periodeAktif) {
            return view('kepsek.penilaian', [
                'periodeAktif'  => null,
                'nilaiDirilis'  => false,
                'jurusanList'   => $jurusanList,
                'jurusanFilter' => $jurusanFilter,
                'siswas'        => Siswa::query()->whereRaw('1 = 0')->paginate(15),
            ]);
        }

        $periodeId = $periodeAktif->id;

        $siswas = Siswa::with(['dudi'])
            ->whereHas('penempatans', fn ($q) => $q->where('periode_pkl_id', $periodeId))
            ->when($jurusanFilter !== '', fn ($q) => $q->where('jurusan', $jurusanFilter))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $siswaIds = $siswas->pluck('id');
        $rerataNilai = Penilaian::whereIn('siswa_id', $siswaIds)
            ->when(Schema::hasColumn('penilaians', 'periode_pkl_id'), fn ($q) => $q->where('periode_pkl_id', $periodeId))
            ->selectRaw('siswa_id, AVG(nilai_teknis) as avg_teknis, AVG(nilai_non_teknis) as avg_non_teknis')
            ->groupBy('siswa_id')
            ->get()
            ->keyBy('siswa_id');

        $siswas->getCollection()->transform(function ($siswa) use ($rerataNilai) {
            $nilai = $rerataNilai->get($siswa->id);
            $siswa->nilai_teknis_akhir = $nilai?->avg_teknis;
            $siswa->nilai_non_teknis_akhir = $nilai?->avg_non_teknis;

            return $siswa;
        });

        return view('kepsek.penilaian', compact(
            'periodeAktif',
            'nilaiDirilis',
            'jurusanList',
            'jurusanFilter',
            'siswas'
        ));
    }

    public function mitra(Request $request)
    {
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);
        $periodeId = $periodeAktif?->id;

        $kuotaPerDudi = $periodeId && Schema::hasTable('dudi_kuotas')
            ? DB::table('dudi_kuotas')
                ->where('periode_pkl_id', $periodeId)
                ->pluck('kuota', 'dudi_id')
            : collect();

        $terisiPerDudi = $periodeId
            ? DB::table('penempatans')
                ->where('periode_pkl_id', $periodeId)
                ->whereNotIn('status', ['belum_ditempatkan', 'ditolak_dudi', 'ditolak'])
                ->select('dudi_id', DB::raw('COUNT(*) as total'))
                ->groupBy('dudi_id')
                ->pluck('total', 'dudi_id')
            : collect();

        $stats = [
            'total_mitra'        => Dudi::count(),
            'mitra_aktif'        => Schema::hasColumn('dudis', 'aktif') ? Dudi::where('aktif', true)->count() : Dudi::count(),
            'total_daya_tampung' => $kuotaPerDudi->sum(),
            'total_terisi'       => $terisiPerDudi->sum(),
        ];

        $dudis = Dudi::query()
            ->orderBy('nama_dudi')
            ->paginate(12)
            ->withQueryString();

        $dudis->getCollection()->transform(function ($dudi) use ($kuotaPerDudi, $terisiPerDudi) {
            $dudi->kuota_periode = (int) ($kuotaPerDudi[$dudi->id] ?? 0);
            $dudi->siswas_count = (int) ($terisiPerDudi[$dudi->id] ?? 0);
            if (! isset($dudi->aktif)) {
                $dudi->aktif = true;
            }

            return $dudi;
        });

        return view('kepsek.mitra', compact(
            'periodeAktif',
            'stats',
            'dudis'
        ));
    }

    public function pengaturan()
    {
        $user = auth()->user();

        return view('kepsek.pengaturan', compact('user'));
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed'                => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min'                      => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi akun Kepala Sekolah berhasil diperbarui.');
    }

    private function getDaftarPeriode()
    {
        return PeriodePkl::query()
            ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'pengajuan' THEN 1 WHEN LOWER(status) = 'persiapan' THEN 2 WHEN LOWER(status) = 'penilaian' THEN 3 ELSE 4 END")
            ->orderByDesc('tanggal_mulai')
            ->get();
    }

    private function resolvePeriodeAktif(Request $request, $daftarPeriode)
    {
        return $request->filled('periode_id')
            ? $daftarPeriode->firstWhere('id', (int) $request->periode_id)
            : $daftarPeriode->first();
    }
}
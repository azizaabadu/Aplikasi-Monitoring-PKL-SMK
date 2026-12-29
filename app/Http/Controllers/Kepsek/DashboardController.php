<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\DudiSekolah;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PenempatanHistory;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Services\KepatuhanLogbookService;
use App\Services\PerluPerhatianService;
use App\Support\PenilaianFinalCalculator;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $schoolId = $this->currentSchoolId($request);
        $partnerDudiIds = $this->partnerDudiIds($schoolId);

        $jurusanList = Schema::hasTable('jurusan')
            ? DB::table('jurusan')
                ->when($schoolId !== null && Schema::hasColumn('jurusan', 'sekolah_id'), fn ($query) => $query->where('sekolah_id', $schoolId))
                ->orderBy('nama_jurusan')
                ->get()
            : DB::table('siswas')
                ->when($schoolId !== null && Schema::hasColumn('siswas', 'sekolah_id'), fn ($query) => $query->where('sekolah_id', $schoolId))
                ->whereNotNull('jurusan')
                ->distinct()
                ->orderBy('jurusan')
                ->get(['jurusan as nama_jurusan'])
                ->map(function ($r, $i) {
                    $r->id = $i + 1;

                    return $r;
                });

        if (! $periodeAktif) {
            return view('kepsek.dashboard', [
                'daftarPeriode' => $daftarPeriode,
                'periodeAktif' => null,
                'sekolahAktif' => $sekolahAktif,
                'jurusanList' => $jurusanList,
                'statusPenempatan' => ['total_siswa' => 0, 'belum_ditempatkan' => 0, 'menunggu_dudi' => 0, 'menunggu_kepala_sekolah' => 0, 'disetujui' => 0],
                'rekapJurusan' => collect(),
                'kuotaTotal' => ['kuota' => 0, 'terisi' => 0, 'sisa' => 0, 'persen' => 0],
                'kuotaPerMitra' => collect(),
                'kehadiranHariIni' => ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'belum' => 0, 'total' => 0],
                'kepatuhanLogbook' => ['persentase_kepatuhan' => 0, 'total_terkirim' => 0, 'total_seharusnya' => 0, 'total_belum_diisi' => 0],
                'pelanggaranStats' => ['ringan' => 0, 'sedang' => 0, 'berat' => 0, 'baru' => 0],
                'pelanggaranBaru' => collect(),
                'perluPerhatian' => collect(),
                'totalSiswa' => Siswa::query()->count(),
            ]);
        }

        $periodeId = $periodeAktif->id;
        $totalSiswa = Siswa::query()->count();

        // 1. Jumlah siswa per status penempatan (Dibatasi periode)
        $rawStatus = DB::table('penempatans')
            ->where('periode_pkl_id', $periodeId)
            ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId))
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
            'total_siswa' => $rawStatus->sum(),
            'belum_ditempatkan' => $jumlahBelum,
            'menunggu_dudi' => $jumlahMenungguDudi,
            'menunggu_kepala_sekolah' => $jumlahMenungguKepsek,
            'disetujui' => $jumlahDisetujui,
        ];

        // 2. Ketercapaian penempatan per jurusan pada periode terpilih
        $rekapJurusan = DB::table('penempatans')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->where('penempatans.periode_pkl_id', $periodeId)
            ->when($schoolId !== null, fn ($query) => $query->where('penempatans.sekolah_id', $schoolId))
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
                ->when($schoolId !== null, fn ($query) => $query->where('dudi_kuotas.sekolah_id', $schoolId))
                ->when($partnerDudiIds !== null, fn ($query) => $partnerDudiIds === []
                    ? $query->whereRaw('1 = 0')
                    : $query->whereIn('dudi_kuotas.dudi_id', $partnerDudiIds))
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
                ->when($schoolId !== null, fn ($query) => $query->where('dudi_kuotas.sekolah_id', $schoolId))
                ->when($partnerDudiIds !== null, fn ($query) => $partnerDudiIds === []
                    ? $query->whereRaw('1 = 0')
                    : $query->whereIn('dudi_kuotas.dudi_id', $partnerDudiIds))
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

        $totalKuota = $kuotaPerMitra->sum('kuota');
        $totalTerisi = $kuotaPerMitra->sum('terisi');
        $kuotaTotal = [
            'kuota' => $totalKuota,
            'terisi' => $totalTerisi,
            'sisa' => max(0, $totalKuota - $totalTerisi),
            'persen' => $totalKuota > 0 ? round(($totalTerisi / $totalKuota) * 100, 1) : 0,
        ];

        // 4. Kehadiran hari ini (`absensis`) pada penempatan aktif periode berjalan
        $today = Carbon::today()->toDateString();
        $siswaAktifIds = DB::table('penempatans')
            ->where('periode_pkl_id', $periodeId)
            ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId))
            ->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI)
            ->pluck('siswa_id')
            ->unique();

        $rawCheckin = DB::table('absensis')
            ->whereIn('siswa_id', $siswaAktifIds)
            ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId))
            ->where('tanggal', $today)
            ->selectRaw('LOWER(status) as status_lower, COUNT(*) as total')
            ->groupBy('status_lower')
            ->pluck('total', 'status_lower');

        $totalSiswaAktif = $siswaAktifIds->count();
        $sudahCheckin = $rawCheckin->sum();
        $kehadiranHariIni = [
            'hadir' => $rawCheckin['hadir'] ?? 0,
            'sakit' => $rawCheckin['sakit'] ?? 0,
            'izin' => $rawCheckin['izin'] ?? 0,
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
                    ->whereColumn('penempatans.sekolah_id', 'dudi_feedback.sekolah_id')
                    ->where('penempatans.periode_pkl_id', '=', $periodeId);
            })
            ->join('dudis', 'dudis.id', '=', 'dudi_feedback.dudi_id')
            ->when($schoolId !== null, fn ($query) => $query->where('dudi_feedback.sekolah_id', $schoolId))
            ->whereRaw("LOWER(COALESCE(dudi_feedback.kategori, '')) = 'pelanggaran'");

        $pelanggaranPerTingkat = (clone $pelanggaranQuery)
            ->selectRaw("LOWER(COALESCE(dudi_feedback.tingkat, 'ringan')) as tingkat_lower, COUNT(DISTINCT dudi_feedback.id) as total")
            ->groupBy('tingkat_lower')
            ->pluck('total', 'tingkat_lower');

        $pelanggaranStats = [
            'ringan' => $pelanggaranPerTingkat['ringan'] ?? 0,
            'sedang' => $pelanggaranPerTingkat['sedang'] ?? 0,
            'berat' => $pelanggaranPerTingkat['berat'] ?? 0,
            'baru' => (clone $pelanggaranQuery)->whereRaw("LOWER(COALESCE(dudi_feedback.status, '')) = 'baru'")->distinct('dudi_feedback.id')->count('dudi_feedback.id'),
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
            'perluPerhatian',
            'totalSiswa'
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
                'daftarPeriode' => $daftarPeriode,
                'periodeAktif' => null,
                'stats' => ['total' => 0, 'disetujui' => 0, 'menunggu' => 0],
                'jurusanList' => $jurusanList,
                'jurusanFilter' => $jurusanFilter,
                'statusFilter' => $statusFilter,
                'penempatans' => Penempatan::query()->whereRaw('1 = 0')->paginate(15),
            ]);
        }

        $baseQuery = Penempatan::query()->where('periode_pkl_id', $periodeAktif->id);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'disetujui' => (clone $baseQuery)->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI)->count(),
            'menunggu' => (clone $baseQuery)->whereIn('status', ['menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek'])->count(),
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
            'daftarPeriode',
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
        $userId = $request->user()->id;
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);

        if (! $periodeAktif) {
            return back()->with('error', 'Tidak ada periode PKL aktif untuk disahkan.');
        }

        if ($action === 'single') {
            $request->validate(['penempatan_id' => ['required', 'integer', 'exists:penempatans,id']]);

            $penempatan = Penempatan::with('siswa')
                ->where('periode_pkl_id', $periodeAktif->id)
                ->findOrFail($request->input('penempatan_id'));

            if (! in_array($penempatan->status, $this->statusMenungguKepsek(), true)) {
                abort(409, 'Penempatan ini belum siap disahkan. DUDI harus mengonfirmasi penempatan terlebih dahulu.');
            }

            if ($penempatan->siswa?->guru_id === null) {
                abort(409, 'Penempatan tidak dapat disetujui karena guru pembimbing belum ditetapkan.');
            }

            DB::transaction(fn () => $this->setujuiSatuPenempatan($penempatan, $userId));

            return back()->with('status', 'Penempatan siswa berhasil disahkan secara resmi.');
        }

        $targets = Penempatan::with('siswa')
            ->where('periode_pkl_id', $periodeAktif->id)
            ->whereIn('status', $this->statusMenungguKepsek())
            ->whereHas('siswa', fn ($query) => $query->whereNotNull('guru_id'))
            ->get();

        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada penempatan yang siap disahkan. Pastikan DUDI sudah mengonfirmasi dan guru pembimbing sudah ditetapkan.');
        }

        DB::transaction(function () use ($targets, $userId): void {
            $targets->each(fn (Penempatan $penempatan) => $this->setujuiSatuPenempatan($penempatan, $userId));
        });

        return back()->with('status', "Berhasil mengesahkan {$targets->count()} penempatan siswa pada periode {$periodeAktif->tahun_ajaran}.");
    }

    /** @return array<int, string> */
    private function statusMenungguKepsek(): array
    {
        return ['menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek'];
    }

    private function setujuiSatuPenempatan(Penempatan $penempatan, int $userId): void
    {
        $statusSebelum = $penempatan->status;

        $penempatan->update([
            'status' => 'disetujui',
            'disetujui_pada' => now(),
        ]);

        if ($penempatan->dudi_id !== null) {
            $penempatan->siswa()->update(['dudi_id' => $penempatan->dudi_id]);
        }

        PenempatanHistory::query()->create([
            'penempatan_id' => $penempatan->id,
            'user_id' => $userId,
            'aksi' => 'disetujui',
            'dudi_sebelum_id' => $penempatan->dudi_id,
            'dudi_sesudah_id' => $penempatan->dudi_id,
            'status_sebelum' => $statusSebelum,
            'status_sesudah' => 'disetujui',
            'alasan' => 'Pengesahan penempatan oleh Kepala Sekolah.',
        ]);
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
            ->when($periodeAktif, function ($query) use ($periodeAktif, $penempatan): void {
                $query->where(function ($feedbackQuery) use ($periodeAktif, $penempatan): void {
                    $feedbackQuery->whereNull('penempatan_id')
                        ->orWhereHas('penempatan', fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodeAktif->id));
                    if ($penempatan !== null) {
                        $feedbackQuery->orWhere('penempatan_id', $penempatan->id);
                    }
                });
            })
            ->orderByDesc('id')
            ->get();

        $nilaiDirilis = $periodeAktif?->nilai_dirilis_at !== null
            || (bool) ($periodeAktif?->nilai_dirilis ?? $periodeAktif?->is_nilai_released ?? false);

        $penilaians = Penilaian::where('siswa_id', $siswa->id)
            ->when($periodeAktif && Schema::hasColumn('penilaians', 'periode_pkl_id'), fn ($q) => $q->where('periode_pkl_id', $periodeAktif->id))
            ->get();

        return view('kepsek.siswa', compact(
            'daftarPeriode',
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
        $schoolId = $this->currentSchoolId($request);
        $today = Carbon::today()->toDateString();

        $siswaAktifIds = $periodeAktif
            ? DB::table('penempatans')
                ->where('periode_pkl_id', $periodeAktif->id)
                ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId))
                ->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI)
                ->pluck('siswa_id')
                ->unique()
            : collect();

        $baseQuery = Absensi::with([
            'siswa.penempatans' => fn ($query) => $query
                ->where('status', 'disetujui')
                ->when($periodeAktif, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodeAktif->id))
                ->with('dudi:id,nama_dudi')
                ->latest('id'),
            'siswa.guru',
        ])
            ->whereDate('tanggal', $today)
            ->whereIn('siswa_id', $siswaAktifIds)
            ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId));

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
            'hadir' => $allToday->filter(fn ($i) => strtolower((string) $i->status) === 'hadir')->count(),
            'izin' => $allToday->filter(fn ($i) => strtolower((string) $i->status) === 'izin')->count(),
            'sakit' => $allToday->filter(fn ($i) => strtolower((string) $i->status) === 'sakit')->count(),
            'kendala' => $kendalaList->count(),
        ];

        $absensis = (clone $baseQuery)
            ->orderByDesc('jam_masuk')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('kepsek.monitoring', compact(
            'daftarPeriode',
            'periodeAktif',
            'stats',
            'kendalaList',
            'absensis'
        ));
    }

    public function feedback(Request $request)
    {
        $daftarPeriode = $this->getDaftarPeriode();
        $periodeAktif = $this->resolvePeriodeAktif($request, $daftarPeriode);
        $feedbacks = DudiFeedback::with(['dudi', 'siswa.user'])
            ->when($periodeAktif, fn ($query) => $query->where(function ($feedbackQuery) use ($periodeAktif): void {
                $feedbackQuery->whereNull('dudi_feedback.penempatan_id')
                    ->orWhereHas('penempatan', fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodeAktif->id));
            }))
            ->orderByRaw("CASE WHEN LOWER(COALESCE(status, '')) = 'baru' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('kepsek.feedback', compact('daftarPeriode', 'periodeAktif', 'feedbacks'));
    }

    public function markSchoolFeedbackRead(Request $request, DudiFeedback $dudiFeedback)
    {
        $isSchoolFeedback = $dudiFeedback->siswa_id === null
            && $dudiFeedback->penempatan_id === null
            && in_array(strtolower(trim((string) $dudiFeedback->kategori)), ['masukan untuk sekolah', 'apresiasi'], true);

        abort_unless($isSchoolFeedback, 403, 'Hanya masukan umum untuk sekolah yang dapat ditandai dibaca.');

        if ($dudiFeedback->status === 'baru') {
            $dudiFeedback->update([
                'status' => 'dibaca',
                'ditindaklanjuti_oleh' => $request->user()->id,
            ]);
        }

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

        $nilaiDirilis = $periodeAktif?->nilai_dirilis_at !== null
            || (bool) ($periodeAktif?->nilai_dirilis ?? $periodeAktif?->is_nilai_released ?? false);

        if (! $periodeAktif) {
            return view('kepsek.penilaian', [
                'daftarPeriode' => $daftarPeriode,
                'periodeAktif' => null,
                'nilaiDirilis' => false,
                'jurusanList' => $jurusanList,
                'jurusanFilter' => $jurusanFilter,
                'siswas' => Siswa::query()->whereRaw('1 = 0')->paginate(15),
            ]);
        }

        $periodeId = $periodeAktif->id;
        $calculator = app(PenilaianFinalCalculator::class);

        $siswas = Siswa::with([
            'dudi',
            'penempatans' => fn ($query) => $query
                ->where('periode_pkl_id', $periodeId)
                ->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI),
            'penilaians' => fn ($query) => $query->where('periode_pkl_id', $periodeId),
        ])
            ->whereHas('penempatans', fn ($q) => $q
                ->where('periode_pkl_id', $periodeId)
                ->whereIn('status', KepatuhanLogbookService::STATUS_DISETUJUI))
            ->when($jurusanFilter !== '', fn ($q) => $q->where('jurusan', $jurusanFilter))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $siswas->getCollection()->transform(function ($siswa) use ($periodeAktif, $nilaiDirilis, $calculator) {
            $penempatan = $siswa->penempatans->first();
            $assessments = $this->assessmentsForPlacement($siswa->penilaians, $penempatan?->dudi_id);

            $siswa->nilai_teknis_akhir = $assessments->avg('nilai_teknis');
            $siswa->nilai_non_teknis_akhir = $assessments->avg('nilai_non_teknis');
            $siswa->nilai_akhir = $nilaiDirilis
                ? $calculator->calculate($siswa, $periodeAktif, $assessments, $penempatan?->dudi_id)
                : null;

            return $siswa;
        });

        return view('kepsek.penilaian', compact(
            'daftarPeriode',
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
        $schoolId = $this->currentSchoolId($request);
        $partnerDudiIds = $this->partnerDudiIds($schoolId);

        $kuotaPerDudi = $periodeId && Schema::hasTable('dudi_kuotas')
            ? DB::table('dudi_kuotas')
                ->where('periode_pkl_id', $periodeId)
                ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId))
                ->when($partnerDudiIds !== null, fn ($query) => $partnerDudiIds === []
                    ? $query->whereRaw('1 = 0')
                    : $query->whereIn('dudi_id', $partnerDudiIds))
                ->pluck('kuota', 'dudi_id')
            : collect();

        $terisiPerDudi = $periodeId
            ? DB::table('penempatans')
                ->where('periode_pkl_id', $periodeId)
                ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId))
                ->when($partnerDudiIds !== null, fn ($query) => $partnerDudiIds === []
                    ? $query->whereRaw('1 = 0')
                    : $query->whereIn('dudi_id', $partnerDudiIds))
                ->whereNotIn('status', ['belum_ditempatkan', 'ditolak_dudi', 'ditolak'])
                ->select('dudi_id', DB::raw('COUNT(*) as total'))
                ->groupBy('dudi_id')
                ->pluck('total', 'dudi_id')
            : collect();

        $dudiQuery = Dudi::query()
            ->when($partnerDudiIds !== null, fn ($query) => $partnerDudiIds === []
                ? $query->whereRaw('1 = 0')
                : $query->whereIn('id', $partnerDudiIds));

        $totalMitra = (clone $dudiQuery)->count();
        $stats = [
            'total_mitra' => $totalMitra,
            'mitra_aktif' => Schema::hasColumn('dudis', 'aktif') ? (clone $dudiQuery)->where('aktif', true)->count() : $totalMitra,
            'total_daya_tampung' => $kuotaPerDudi->sum(),
            'total_terisi' => $terisiPerDudi->sum(),
        ];

        $dudis = $dudiQuery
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
            'daftarPeriode',
            'periodeAktif',
            'stats',
            'dudis'
        ));
    }

    public function pengaturan(Request $request)
    {
        $user = $request->user()->load('sekolah');

        return view('kepsek.pengaturan', compact('user'));
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi akun Kepala Sekolah berhasil diperbarui.');
    }

    /**
     * @param  Collection<int, Penilaian>  $assessments
     * @return Collection<int, Penilaian>
     */
    private function assessmentsForPlacement(Collection $assessments, ?int $dudiId): Collection
    {
        return $assessments
            ->filter(fn (Penilaian $assessment): bool => $assessment->penilai !== 'Industri'
                || $assessment->dudi_id === null
                || $dudiId === null
                || (int) $assessment->dudi_id === $dudiId)
            ->values();
    }

    private function currentSchoolId(Request $request): ?int
    {
        $sekolahId = $request->user()?->sekolah_id ?? app(TenantContext::class)->sekolahId();

        return $sekolahId !== null ? (int) $sekolahId : null;
    }

    /** @return array<int, int>|null */
    private function partnerDudiIds(?int $sekolahId): ?array
    {
        if ($sekolahId === null) {
            return null;
        }

        return DudiSekolah::query()
            ->where('sekolah_id', $sekolahId)
            ->where('status', 'aktif')
            ->pluck('dudi_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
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

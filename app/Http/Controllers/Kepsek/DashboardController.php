<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Jurnal;
use App\Models\Jurusan;
use App\Models\Penempatan;
use App\Models\PenempatanHistory;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Eksekutif Kepala Sekolah (PRD Bagian 5.8)
     */
    public function dashboard(Request $request): View
    {
        $periodeAktif = $this->periodeUtama($request->integer('periode_id') ?: null);
        $periodeId = $periodeAktif?->id;
        $penempatansPeriode = Penempatan::query()->where('periode_pkl_id', $periodeId);
        $totalSiswa = Siswa::count();
        $placementCounts = (clone $penempatansPeriode)
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $totalPenempatan = (clone $penempatansPeriode)->count();
        $penempatanDisetujui = (int) $placementCounts->get('disetujui', 0);
        $penempatanMenunggu = (int) $placementCounts->get('menunggu_persetujuan', 0);
        $penempatanMenungguDudi = (int) $placementCounts->get('menunggu_dudi', 0);
        $penempatanDitolak = (int) $placementCounts->get('ditolak', 0);
        $siswaBelumPenempatan = max(
            0,
            $totalSiswa - (clone $penempatansPeriode)
                ->where('status', '<>', 'ditolak')
                ->distinct()
                ->count('siswa_id'),
        );

        $activeDudiIds = DudiSekolah::query()
            ->where('sekolah_id', app(TenantContext::class)->sekolahId())
            ->where('status', 'aktif')
            ->select('dudi_id');
        $totalDudi = Dudi::query()->where('aktif', true)->whereIn('id', $activeDudiIds)->count();
        $totalKuotaDudi = DudiKuota::query()
            ->where('periode_pkl_id', $periodeId)
            ->whereIn('dudi_id', $activeDudiIds)
            ->whereHas('dudi', fn ($query) => $query->where('aktif', true))
            ->sum('kuota');
        $kuotaTerisi = (clone $penempatansPeriode)
            ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui'])
            ->count();

        $today = now()->toDateString();
        $todayAbsensis = Absensi::query()
            ->whereDate('tanggal', $today)
            ->whereHas('siswa.penempatans', fn ($query) => $query
                ->where('periode_pkl_id', $periodeId)
                ->where('status', 'disetujui'))
            ->get();
        $hadirToday = $todayAbsensis->where('status', 'Hadir')->count();
        $izinToday = $todayAbsensis->where('status', 'Izin')->count();
        $sakitToday = $todayAbsensis->where('status', 'Sakit')->count();
        $kendalaToday = Absensi::query()
            ->with(['siswa.dudi', 'siswa.guru'])
            ->whereDate('tanggal', $today)
            ->whereHas('siswa.penempatans', fn ($query) => $query
                ->where('periode_pkl_id', $periodeId)
                ->where('status', 'disetujui'))
            ->where(fn ($query) => $query
                ->where('status', 'Sakit')
                ->orWhereIn('kondisi', ['kurang_sehat', 'ada_kendala'])
                ->orWhere('ada_kendala', true))
            ->get();

        $studentCountsByMajor = Siswa::query()
            ->selectRaw('jurusan, COUNT(*) as total_siswa')
            ->groupBy('jurusan')
            ->pluck('total_siswa', 'jurusan');
        $placedCountsByMajor = (clone $penempatansPeriode)
            ->where('status', 'disetujui')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->selectRaw('siswas.jurusan, COUNT(DISTINCT penempatans.siswa_id) as total')
            ->groupBy('siswas.jurusan')
            ->pluck('total', 'siswas.jurusan');
        $jurusanNames = Jurusan::query()
            ->orderBy('nama_jurusan')
            ->pluck('nama_jurusan')
            ->merge($studentCountsByMajor->keys())
            ->filter()
            ->unique()
            ->values();
        $rekapJurusan = $jurusanNames->map(function (string $namaJurusan) use ($studentCountsByMajor, $placedCountsByMajor): array {
            $totalJurusan = (int) $studentCountsByMajor->get($namaJurusan, 0);
            $ditempatkan = (int) $placedCountsByMajor->get($namaJurusan, 0);

            return [
                'nama' => $namaJurusan,
                'total_siswa' => $totalJurusan,
                'ditempatkan' => $ditempatkan,
                'persen' => $totalJurusan > 0 ? round(($ditempatkan / $totalJurusan) * 100, 1) : 0,
            ];
        });

        $jurnalsPeriode = Jurnal::query()
            ->where('is_draft', false)
            ->whereHas('siswa.penempatans', fn ($query) => $query
                ->where('periode_pkl_id', $periodeId)
                ->where('status', 'disetujui')
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('jurnals.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('jurnals.tanggal', '<=', 'periode_pkl.tanggal_selesai')));
        $totalLogbookTerkirim = (clone $jurnalsPeriode)->count();
        $logbookTepatWaktu = (clone $jurnalsPeriode)->where('terlambat', false)->count();
        $logbookTerlambat = (clone $jurnalsPeriode)->where('terlambat', true)->count();
        $kepatuhanLogbook = $totalLogbookTerkirim > 0
            ? round(($logbookTepatWaktu / $totalLogbookTerkirim) * 100, 1)
            : 0;

        $pelanggaranPerTingkat = collect(['ringan' => 0, 'sedang' => 0, 'berat' => 0]);
        $pelanggaranPeriode = DudiFeedback::query()
            ->where('kategori', 'Pelanggaran')
            ->whereHas('penempatan', fn ($query) => $query->where('periode_pkl_id', $periodeId))
            ->select('tingkat')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('tingkat')
            ->pluck('total', 'tingkat');
        foreach ($pelanggaranPeriode as $tingkat => $total) {
            if ($pelanggaranPerTingkat->has($tingkat)) {
                $pelanggaranPerTingkat->put($tingkat, (int) $total);
            }
        }

        $recentPenempatans = (clone $penempatansPeriode)
            ->with(['siswa', 'dudi'])
            ->latest()
            ->take(5)
            ->get();

        return view('kepsek.dashboard', compact(
            'periodeAktif',
            'totalSiswa',
            'totalPenempatan',
            'penempatanDisetujui',
            'penempatanMenunggu',
            'penempatanMenungguDudi',
            'penempatanDitolak',
            'siswaBelumPenempatan',
            'totalDudi',
            'totalKuotaDudi',
            'kuotaTerisi',
            'todayAbsensis',
            'hadirToday',
            'izinToday',
            'sakitToday',
            'kendalaToday',
            'rekapJurusan',
            'recentPenempatans',
            'totalLogbookTerkirim',
            'logbookTepatWaktu',
            'logbookTerlambat',
            'kepatuhanLogbook',
            'pelanggaranPerTingkat',
        ));
    }

    /**
     * Halaman Persetujuan Penempatan Siswa (PRD T6)
     */
    public function penempatan(Request $request): View
    {
        $jurusanFilter = $request->query('jurusan');
        $statusFilter = $request->query('status');

        $periodeAktif = $this->periodeUtama($request->integer('periode_id') ?: null);
        $query = Penempatan::query()
            ->where('periode_pkl_id', $periodeAktif?->id)
            ->with(['siswa.guru', 'dudi', 'periodePkl', 'histories.user']);

        if ($jurusanFilter) {
            $query->whereHas('siswa', fn ($q) => $q->where('jurusan', $jurusanFilter));
        }

        if ($statusFilter && in_array($statusFilter, ['disetujui', 'menunggu_persetujuan', 'menunggu_dudi'], true)) {
            $query->where('status', $statusFilter);
        }

        $penempatans = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Penempatan::query()->where('periode_pkl_id', $periodeAktif?->id)->count(),
            'disetujui' => Penempatan::query()->where('periode_pkl_id', $periodeAktif?->id)->where('status', 'disetujui')->count(),
            'menunggu' => Penempatan::query()->where('periode_pkl_id', $periodeAktif?->id)->where('status', 'menunggu_persetujuan')->count(),
        ];

        $jurusanList = Jurusan::pluck('nama_jurusan');

        return view('kepsek.penempatan', compact('penempatans', 'stats', 'jurusanList', 'jurusanFilter', 'statusFilter', 'periodeAktif'));
    }

    /**
     * Aksi Pengesahan / Persetujuan Penempatan oleh Kepala Sekolah (PRD T6)
     */
    public function setujuiPenempatan(Request $request): RedirectResponse
    {
        $request->validate([
            'action' => ['required', 'in:single,all'],
            'penempatan_id' => ['required_if:action,single', 'integer'],
        ]);
        $periodeAktif = $this->periodeUtama($request->integer('periode_id') ?: null);

        abort_if($periodeAktif === null, 409, 'Tidak ada periode PKL untuk disahkan.');

        $penempatanId = $request->input('penempatan_id');
        $action = $request->input('action');

        if ($action === 'all') {
            DB::transaction(function () use ($periodeAktif, $request): void {
                $penempatansMenunggu = Penempatan::query()
                    ->where('periode_pkl_id', $periodeAktif->id)
                    ->where('status', 'menunggu_persetujuan')
                    ->with('siswa:id,guru_id')
                    ->lockForUpdate()
                    ->get();

                if ($penempatansMenunggu->contains(fn (Penempatan $penempatan): bool => $penempatan->siswa?->guru_id === null)) {
                    throw ValidationException::withMessages([
                        'guru_pembimbing' => 'Tetapkan guru pembimbing untuk setiap siswa sebelum mengesahkan seluruh penempatan.',
                    ]);
                }

                foreach ($penempatansMenunggu as $penempatan) {
                    $statusSebelum = $penempatan->status;
                    $penempatan->update([
                        'status' => 'disetujui',
                        'disetujui_pada' => now(),
                    ]);
                    $penempatan->siswa?->update(['dudi_id' => $penempatan->dudi_id]);
                    PenempatanHistory::query()->create([
                        'penempatan_id' => $penempatan->id,
                        'user_id' => $request->user()->id,
                        'aksi' => 'disetujui',
                        'dudi_sebelum_id' => $penempatan->dudi_id,
                        'dudi_sesudah_id' => $penempatan->dudi_id,
                        'status_sebelum' => $statusSebelum,
                        'status_sesudah' => 'disetujui',
                    ]);
                }
            });

            return back()->with('status', 'Seluruh daftar akhir penempatan siswa PKL berhasil disahkan oleh Kepala Sekolah.');
        }

        if ($penempatanId) {
            $penempatan = Penempatan::query()
                ->where('periode_pkl_id', $periodeAktif->id)
                ->with('siswa:id,guru_id')
                ->findOrFail($penempatanId);

            abort_unless($penempatan->status === 'menunggu_persetujuan', 409);

            if ($penempatan->siswa?->guru_id === null) {
                return back()->with('error', 'Tetapkan guru pembimbing untuk siswa ini sebelum mengesahkan penempatan.');
            }

            DB::transaction(function () use ($penempatan, $request): void {
                $lockedPlacement = Penempatan::query()
                    ->whereKey($penempatan->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless($lockedPlacement->status === 'menunggu_persetujuan', 409);

                $statusSebelum = $lockedPlacement->status;
                $lockedPlacement->update([
                    'status' => 'disetujui',
                    'disetujui_pada' => now(),
                ]);
                $lockedPlacement->siswa?->update(['dudi_id' => $lockedPlacement->dudi_id]);
                PenempatanHistory::query()->create([
                    'penempatan_id' => $lockedPlacement->id,
                    'user_id' => $request->user()->id,
                    'aksi' => 'disetujui',
                    'dudi_sebelum_id' => $lockedPlacement->dudi_id,
                    'dudi_sesudah_id' => $lockedPlacement->dudi_id,
                    'status_sebelum' => $statusSebelum,
                    'status_sesudah' => 'disetujui',
                ]);
            });

            return back()->with('status', "Penempatan siswa {$penempatan->siswa?->nama} di {$penempatan->dudi?->nama_dudi} berhasil disahkan.");
        }

        return back()->with('error', 'Pilih penempatan yang ingin disahkan.');
    }

    /**
     * Monitoring Presensi & Kendala Harian Sekolah (PRD K1)
     */
    public function monitoring(Request $request): View
    {
        $periodeAktif = $this->periodeUtama($request->integer('periode_id') ?: null);
        $today = now()->toDateString();
        $absensiPeriode = Absensi::query()
            ->whereDate('tanggal', $today)
            ->whereHas('siswa.penempatans', fn ($query) => $query
                ->where('periode_pkl_id', $periodeAktif?->id)
                ->where('status', 'disetujui'));
        $absensis = (clone $absensiPeriode)
            ->with(['siswa.dudi', 'siswa.guru'])
            ->latest('jam_masuk')
            ->paginate(15)
            ->withQueryString();

        $kendalaList = (clone $absensiPeriode)
            ->with(['siswa.dudi', 'siswa.guru'])
            ->where(fn ($query) => $query
                ->where('status', 'Sakit')
                ->orWhereIn('kondisi', ['kurang_sehat', 'ada_kendala'])
                ->orWhere('ada_kendala', true))
            ->get();

        $stats = [
            'total_absen' => (clone $absensiPeriode)->count(),
            'hadir' => (clone $absensiPeriode)->where('status', 'Hadir')->count(),
            'izin' => (clone $absensiPeriode)->where('status', 'Izin')->count(),
            'sakit' => (clone $absensiPeriode)->where('status', 'Sakit')->count(),
            'kendala' => $kendalaList->count(),
        ];

        return view('kepsek.monitoring', compact('absensis', 'kendalaList', 'stats', 'periodeAktif'));
    }

    public function feedback(): View
    {
        $feedbacks = DudiFeedback::query()
            ->with(['siswa.user', 'dudi', 'penulis', 'penindaklanjut'])
            ->latest()
            ->paginate(20);

        return view('kepsek.feedback', compact('feedbacks'));
    }

    public function markSchoolFeedbackRead(Request $request, DudiFeedback $dudiFeedback): RedirectResponse
    {
        abort_unless($dudiFeedback->kategori === 'Masukan untuk sekolah' && $dudiFeedback->siswa_id === null, 403);
        abort_unless($dudiFeedback->status === 'baru', 409);

        DB::transaction(function () use ($dudiFeedback, $request): void {
            $feedback = DudiFeedback::query()->lockForUpdate()->findOrFail($dudiFeedback->id);
            abort_unless($feedback->kategori === 'Masukan untuk sekolah' && $feedback->siswa_id === null, 403);
            abort_unless($feedback->status === 'baru', 409);

            $feedback->update([
                'status' => 'dibaca',
                'ditindaklanjuti_oleh' => $request->user()->id,
            ]);
        });

        return back()->with('status', 'Masukan umum DUDI ditandai sudah dibaca.');
    }

    /**
     * Rekapitulasi Nilai PKL Siswa (PRD N6)
     */
    public function penilaian(Request $request): View
    {
        $jurusanFilter = $request->query('jurusan');
        $periodeAktif = $this->periodeUtama($request->integer('periode_id') ?: null);
        $nilaiDirilis = (bool) $periodeAktif?->nilai_dirilis;
        $relations = [
            'guru',
            'penempatans' => fn ($placementQuery) => $placementQuery
                ->where('periode_pkl_id', $periodeAktif?->id)
                ->where('status', 'disetujui')
                ->with('dudi'),
        ];

        if ($nilaiDirilis) {
            $relations['penilaians'] = fn ($assessmentQuery) => $assessmentQuery
                ->where('periode_pkl_id', $periodeAktif?->id);
        }

        $query = Siswa::query()
            ->whereHas('penempatans', fn ($placementQuery) => $placementQuery
                ->where('periode_pkl_id', $periodeAktif?->id)
                ->where('status', 'disetujui'))
            ->with($relations);

        if ($jurusanFilter) {
            $query->where('jurusan', $jurusanFilter);
        }

        $siswas = $query->paginate(15)->withQueryString();
        $siswas->getCollection()->each(function (Siswa $siswa) use ($nilaiDirilis): void {
            $penempatanAktif = $siswa->penempatans->first();
            $siswa->setRelation('dudi', $penempatanAktif?->dudi);

            $assessments = $nilaiDirilis ? $siswa->penilaians : collect();
            $siswa->setRelation('penilaians', $assessments);
            $nilaiTeknis = $assessments->isNotEmpty() ? $assessments->avg('nilai_teknis') : null;
            $nilaiNonTeknis = $assessments->isNotEmpty() ? $assessments->avg('nilai_non_teknis') : null;

            $siswa->setAttribute('nilai_teknis_akhir', $nilaiTeknis);
            $siswa->setAttribute('nilai_non_teknis_akhir', $nilaiNonTeknis);
        });
        $jurusanList = Jurusan::pluck('nama_jurusan');

        return view('kepsek.penilaian', compact('siswas', 'jurusanList', 'jurusanFilter', 'periodeAktif', 'nilaiDirilis'));
    }

    /**
     * Direktori Mitra DUDI & Daya Tampung (PRD 5.1)
     */
    public function mitra(Request $request): View
    {
        $periodeAktif = $this->periodeUtama($request->integer('periode_id') ?: null);
        $activeDudiIds = DudiSekolah::query()
            ->where('sekolah_id', app(TenantContext::class)->sekolahId())
            ->where('status', 'aktif')
            ->select('dudi_id');
        $dudis = Dudi::query()
            ->whereIn('id', $activeDudiIds)
            ->orderBy('nama_dudi')
            ->paginate(12)
            ->withQueryString();
        $kuotaPerDudi = DudiKuota::query()
            ->where('periode_pkl_id', $periodeAktif?->id)
            ->whereHas('dudi', fn ($query) => $query->where('aktif', true))
            ->pluck('kuota', 'dudi_id');
        $penempatanPerDudi = Penempatan::query()
            ->where('periode_pkl_id', $periodeAktif?->id)
            ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui'])
            ->whereHas('dudi', fn ($query) => $query->where('aktif', true))
            ->selectRaw('dudi_id, COUNT(DISTINCT siswa_id) as total')
            ->groupBy('dudi_id')
            ->pluck('total', 'dudi_id');
        $dudis->getCollection()->each(function (Dudi $dudi) use ($kuotaPerDudi, $penempatanPerDudi): void {
            $dudi->setAttribute('kuota_periode', (int) $kuotaPerDudi->get($dudi->id, 0));
            $dudi->setAttribute('siswas_count', (int) $penempatanPerDudi->get($dudi->id, 0));
        });

        $stats = [
            'total_mitra' => Dudi::query()->whereIn('id', $activeDudiIds)->count(),
            'mitra_aktif' => Dudi::query()->where('aktif', true)->whereIn('id', $activeDudiIds)->count(),
            'total_daya_tampung' => DudiKuota::query()
                ->where('periode_pkl_id', $periodeAktif?->id)
                ->whereIn('dudi_id', $activeDudiIds)
                ->whereHas('dudi', fn ($query) => $query->where('aktif', true))
                ->sum('kuota'),
            'total_terisi' => $penempatanPerDudi->sum(),
        ];

        return view('kepsek.mitra', compact('dudis', 'stats', 'periodeAktif'));
    }

    public function showSiswa(Request $request, Siswa $siswa): View
    {
        $periodeAktif = $this->periodeUtama($request->integer('periode_id') ?: null);
        $siswa->load('guru.user');
        $penempatan = $siswa->penempatans()
            ->where('periode_pkl_id', $periodeAktif?->id)
            ->with(['dudi', 'histories.user', 'histories.dudiSebelum', 'histories.dudiSesudah'])
            ->first();

        $absensis = Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->when(
                $periodeAktif !== null,
                fn ($query) => $query->whereBetween('tanggal', [
                    $periodeAktif->tanggal_mulai,
                    $periodeAktif->tanggal_selesai,
                ]),
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->latest('tanggal')
            ->take(20)
            ->get();
        $jurnals = Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->where('is_draft', false)
            ->when(
                $periodeAktif !== null,
                fn ($query) => $query->whereBetween('tanggal', [
                    $periodeAktif->tanggal_mulai,
                    $periodeAktif->tanggal_selesai,
                ]),
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->latest('tanggal')
            ->take(20)
            ->get();
        $feedbacks = DudiFeedback::query()
            ->where('siswa_id', $siswa->id)
            ->when(
                $periodeAktif !== null,
                fn ($query) => $query->whereHas('penempatan', fn ($placementQuery) => $placementQuery
                    ->where('periode_pkl_id', $periodeAktif->id)),
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->with(['dudi', 'penulis', 'penindaklanjut'])
            ->latest()
            ->get();
        $nilaiDirilis = (bool) $periodeAktif?->nilai_dirilis;
        $penilaians = $nilaiDirilis
            ? Penilaian::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodeAktif?->id)
                ->orderBy('penilai')
                ->get()
            : collect();

        return view('kepsek.siswa', compact(
            'siswa',
            'periodeAktif',
            'penempatan',
            'absensis',
            'jurnals',
            'feedbacks',
            'penilaians',
            'nilaiDirilis',
        ));
    }

    /**
     * Pengaturan Profil Kepala Sekolah
     */
    public function pengaturan(Request $request): View
    {
        $user = $request->user();

        return view('kepsek.pengaturan', compact('user'));
    }

    /**
     * Update Password Kepala Sekolah
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function periodeUtama(?int $periodeId = null): ?PeriodePkl
    {
        if ($periodeId !== null) {
            $requestedPeriod = PeriodePkl::query()->find($periodeId);
            if ($requestedPeriod !== null) {
                return $requestedPeriod;
            }
        }

        return PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan', 'persiapan', 'penilaian'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 WHEN status = 'pengajuan' THEN 1 WHEN status = 'persiapan' THEN 2 ELSE 3 END")
            ->latest('tanggal_mulai')
            ->first()
            ?? PeriodePkl::query()->latest('tanggal_mulai')->first();
    }
}

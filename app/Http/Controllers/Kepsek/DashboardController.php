<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Jurusan;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Eksekutif Kepala Sekolah (PRD Bagian 5.8)
     */
    public function dashboard(Request $request): View
    {
        $periodeAktif = PeriodePkl::query()
            ->where('status', 'berjalan')
            ->orderByDesc('tanggal_mulai')
            ->first() ?? PeriodePkl::query()->latest('tanggal_mulai')->first();

        $sekolahId = app(TenantContext::class)->sekolahId();
        $sekolah = $sekolahId === null ? null : Sekolah::query()->find($sekolahId);
        $totalSiswa = Siswa::count();
        $penempatanPeriode = Penempatan::query()
            ->when($periodeAktif !== null, fn ($query) => $query->where('periode_pkl_id', $periodeAktif->id), fn ($query) => $query->whereRaw('1 = 0'));
        $totalPenempatan = (clone $penempatanPeriode)->count();
        $penempatanDisetujui = (clone $penempatanPeriode)->where('status', 'disetujui')->count();
        $penempatanMenunggu = (clone $penempatanPeriode)->where('status', 'menunggu_persetujuan')->count();
        $siswaBelumPenempatan = $periodeAktif === null
            ? 0
            : Siswa::query()
                ->whereDoesntHave('penempatans', fn ($query) => $query
                    ->where('periode_pkl_id', $periodeAktif->id)
                    ->where('status', 'disetujui'))
                ->count();

        $activeDudiIds = DudiSekolah::query()
            ->where('sekolah_id', $sekolahId)
            ->where('status', 'aktif')
            ->select('dudi_id');
        $totalDudi = Dudi::query()->where('aktif', true)->whereIn('id', $activeDudiIds)->count();
        $totalKuotaDudi = DudiKuota::query()
            ->whereIn('dudi_id', $activeDudiIds)
            ->when($periodeAktif !== null, fn ($query) => $query->where('periode_pkl_id', $periodeAktif->id))
            ->sum('kuota');

        // Rekapitulasi Presensi Hari Ini (PRD K1)
        $today = now()->toDateString();
        $todayAbsensis = Absensi::query()
            ->whereDate('tanggal', $today)
            ->when($periodeAktif !== null, fn ($query) => $query->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('periode_pkl_id', $periodeAktif->id)
                ->where('status', 'disetujui')
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereDate('tanggal_mulai', '<=', $today)
                    ->whereDate('tanggal_selesai', '>=', $today))), fn ($query) => $query->whereRaw('1 = 0'))
            ->get();
        $hadirToday = $todayAbsensis->where('status', 'Hadir')->count();
        $izinToday = $todayAbsensis->where('status', 'Izin')->count();
        $sakitToday = $todayAbsensis->where('status', 'Sakit')->count();

        // Siswa yang melaporkan kendala atau sakit hari ini (PRD K1 monitoring)
        $kendalaToday = Absensi::query()
            ->with([
                'siswa.dudi',
                'siswa.guru',
                'siswa.penempatans' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->where('periode_pkl_id', $periodeAktif?->id)
                    ->latest('id')
                    ->limit(1)
                    ->with('dudi:id,nama_dudi'),
            ])
            ->whereDate('tanggal', $today)
            ->whereIn('kondisi', ['kurang_sehat', 'ada_kendala'])
            ->when($periodeAktif !== null, fn ($query) => $query->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('periode_pkl_id', $periodeAktif->id)
                ->where('status', 'disetujui')
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereDate('tanggal_mulai', '<=', $today)
                    ->whereDate('tanggal_selesai', '>=', $today))), fn ($query) => $query->whereRaw('1 = 0'))
            ->get();

        // Rekap per jurusan
        $jurusanList = Jurusan::all();
        $rekapJurusan = [];
        foreach ($jurusanList as $jur) {
            $countSiswaJur = Siswa::where('jurusan', $jur->nama_jurusan)->count();
            $countPlacedJur = (clone $penempatanPeriode)
                ->where('status', 'disetujui')
                ->whereHas('siswa', fn ($query) => $query->where('jurusan', $jur->nama_jurusan))
                ->distinct('siswa_id')
                ->count('siswa_id');
            $rekapJurusan[] = [
                'nama' => $jur->nama_jurusan,
                'total_siswa' => $countSiswaJur,
                'ditempatkan' => $countPlacedJur,
                'persen' => $countSiswaJur > 0 ? round(($countPlacedJur / $countSiswaJur) * 100, 1) : 0,
            ];
        }

        // 5 Penempatan Terbaru
        $recentPenempatans = (clone $penempatanPeriode)->with(['siswa', 'dudi'])
            ->latest()
            ->paginate(3)
            ->withQueryString();

        return view('kepsek.dashboard', compact(
            'periodeAktif',
            'sekolah',
            'totalSiswa',
            'totalPenempatan',
            'penempatanDisetujui',
            'penempatanMenunggu',
            'siswaBelumPenempatan',
            'totalDudi',
            'totalKuotaDudi',
            'todayAbsensis',
            'hadirToday',
            'izinToday',
            'sakitToday',
            'kendalaToday',
            'rekapJurusan',
            'recentPenempatans'
        ));
    }

    /**
     * Halaman Persetujuan Penempatan Siswa (PRD T6)
     */
    public function penempatan(Request $request): View
    {
        $jurusanFilter = $request->query('jurusan');
        $statusFilter = $request->query('status'); // semua, disetujui, menunggu_persetujuan

        $query = Penempatan::with(['siswa.guru', 'dudi', 'periodePkl']);

        if ($jurusanFilter) {
            $query->whereHas('siswa', fn ($q) => $q->where('jurusan', $jurusanFilter));
        }

        if ($statusFilter && in_array($statusFilter, ['disetujui', 'menunggu_persetujuan', 'menunggu_dudi'], true)) {
            $query->where('status', $statusFilter);
        }

        $penempatans = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Penempatan::count(),
            'disetujui' => Penempatan::where('status', 'disetujui')->count(),
            'menunggu' => Penempatan::where('status', 'menunggu_persetujuan')->count(),
        ];

        $jurusanList = Jurusan::pluck('nama_jurusan');

        return view('kepsek.penempatan', compact('penempatans', 'stats', 'jurusanList', 'jurusanFilter', 'statusFilter'));
    }

    /**
     * Aksi Pengesahan / Persetujuan Penempatan oleh Kepala Sekolah (PRD T6)
     */
    public function setujuiPenempatan(Request $request): RedirectResponse
    {
        $penempatanId = $request->input('penempatan_id');
        $action = $request->input('action'); // 'single' atau 'all'

        if ($action === 'all') {
            $penempatansMenunggu = Penempatan::query()
                ->with('siswa:id,guru_id')
                ->where('status', 'menunggu_persetujuan')
                ->get();

            if ($penempatansMenunggu->contains(fn (Penempatan $penempatan): bool => $penempatan->siswa?->guru_id === null)) {
                return back()->with('error', 'Tetapkan guru pembimbing untuk setiap siswa sebelum mengesahkan seluruh penempatan.');
            }

            DB::transaction(function () use ($penempatansMenunggu): void {
                foreach ($penempatansMenunggu as $penempatan) {
                    $penempatan->update([
                        'status' => 'disetujui',
                        'disetujui_pada' => now(),
                    ]);
                }
            });

            return back()->with('status', 'Seluruh daftar akhir penempatan siswa PKL berhasil disahkan oleh Kepala Sekolah.');
        }

        if ($penempatanId) {
            $penempatan = Penempatan::with('siswa:id,guru_id')->findOrFail($penempatanId);

            abort_unless($penempatan->status === 'menunggu_persetujuan', 409);

            if ($penempatan->siswa?->guru_id === null) {
                return back()->with('error', 'Tetapkan guru pembimbing untuk siswa ini sebelum mengesahkan penempatan.');
            }

            DB::transaction(function () use ($penempatan): void {
                $penempatan->update([
                    'status' => 'disetujui',
                    'disetujui_pada' => now(),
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
        $today = now()->toDateString();
        $absensis = Absensi::with(['siswa.penempatans' => fn ($query) => $query->where('status', 'disetujui')->latest('id')->limit(1)->with('dudi:id,nama_dudi'), 'siswa.guru'])
            ->where('tanggal', $today)
            ->latest('jam_masuk')
            ->paginate(15);

        $kendalaList = Absensi::with(['siswa.penempatans' => fn ($query) => $query->where('status', 'disetujui')->latest('id')->limit(1)->with('dudi:id,nama_dudi'), 'siswa.guru'])
            ->where('tanggal', $today)
            ->whereIn('kondisi', ['kurang_sehat', 'ada_kendala'])
            ->get();

        $stats = [
            'total_absen' => Absensi::where('tanggal', $today)->count(),
            'hadir' => Absensi::where('tanggal', $today)->where('status', 'Hadir')->count(),
            'izin' => Absensi::where('tanggal', $today)->where('status', 'Izin')->count(),
            'sakit' => Absensi::where('tanggal', $today)->where('status', 'Sakit')->count(),
            'kendala' => $kendalaList->count(),
        ];

        return view('kepsek.monitoring', compact('absensis', 'kendalaList', 'stats'));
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

        $query = Siswa::with(['guru', 'penempatans' => fn ($query) => $query->where('status', 'disetujui')->latest('id')->with('dudi:id,nama_dudi')]);

        if ($jurusanFilter) {
            $query->where('jurusan', $jurusanFilter);
        }

        $siswas = $query->paginate(15)->withQueryString();
        $jurusanList = Jurusan::pluck('nama_jurusan');

        return view('kepsek.penilaian', compact('siswas', 'jurusanList', 'jurusanFilter'));
    }

    /**
     * Direktori Mitra DUDI & Daya Tampung (PRD 5.1)
     */
    public function mitra(Request $request): View
    {
        $activeDudiIds = DudiSekolah::query()
            ->where('sekolah_id', app(TenantContext::class)->sekolahId())
            ->where('status', 'aktif')
            ->select('dudi_id');
        $dudis = Dudi::withCount('penempatans')
            ->whereIn('id', $activeDudiIds)
            ->orderBy('nama_dudi')
            ->paginate(12);

        $stats = [
            'total_mitra' => Dudi::whereIn('id', $activeDudiIds)->count(),
            'mitra_aktif' => Dudi::where('aktif', true)->whereIn('id', $activeDudiIds)->count(),
            'total_daya_tampung' => DudiKuota::whereIn('dudi_id', $activeDudiIds)->sum('kuota'),
            'total_terisi' => Penempatan::count(),
        ];

        return view('kepsek.mitra', compact('dudis', 'stats'));
    }

    /**
     * Pengaturan Profil Kepala Sekolah
     */
    public function pengaturan(Request $request): View
    {
        $user = $request->user()->load('sekolah');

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
}

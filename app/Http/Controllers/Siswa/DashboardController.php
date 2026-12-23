<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\SertifikatDudi;
use App\Models\Siswa;
use App\Support\PenilaianFinalCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function penempatan(Request $request): View
    {
        $siswa = $request->user()->siswa()->with(['guru.user', 'penempatans.periodePkl', 'penempatans.dudi'])->first();
        $penempatan = $siswa?->penempatans
            ->where('status', 'disetujui')
            ->sortBy(fn (Penempatan $item): int => match ($item->periodePkl?->status) {
                'berjalan' => 0,
                'pengajuan' => 1,
                'persiapan' => 2,
                'penilaian' => 3,
                default => 4,
            })
            ->first();
        $penempatanDalamProses = $siswa?->penempatans
            ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan'])
            ->sortByDesc('id')
            ->first();

        return view('siswa.penempatan-data', compact('siswa', 'penempatan', 'penempatanDalamProses'));
    }

    public function penilaian(Request $request, PenilaianFinalCalculator $calculator): View
    {
        $siswa = $request->user()->siswa()->first();
        $placement = $siswa?->penempatans()
            ->where('status', 'disetujui')
            ->with(['periodePkl', 'dudi:id,nama_dudi'])
        $siswa = $request->user()->siswa()->with('dudi')->first();
        $placement = $siswa?->penempatans()
            ->where('status', 'disetujui')
            ->with('periodePkl')
            ->latest('id')
            ->first();
        $periodePkl = $placement?->periodePkl;
        $nilaiDirilis = $periodePkl?->nilai_dirilis_at !== null;
        $penilaians = $nilaiDirilis
            ? $siswa->penilaians()->where('periode_pkl_id', $periodePkl->id)->get()
            : collect();
        $nilaiAkhir = $nilaiDirilis ? $calculator->calculate($siswa, $periodePkl, $penilaians) : null;
        $sertifikats = SertifikatDudi::query()
            ->where('siswa_id', $siswa?->id ?? 0)
            ->with(['siswa:id,nama,nis', 'dudi:id,nama_dudi'])
            ->latest()
            ->paginate(6, ['*'], 'sertifikat_page');

        return view('siswa.penilaian', compact(
            'siswa', 'penilaians', 'periodePkl', 'nilaiDirilis', 'nilaiAkhir', 'sertifikats', 'placement'
            'siswa', 'penilaians', 'periodePkl', 'nilaiDirilis', 'nilaiAkhir', 'sertifikats'
        ));
    }

    public function pengaturan(Request $request): View
    {
        $user = $request->user();
        $siswa = $user->siswa()->with([
            'guru',
            'dudi',
            'sekolah',
            'penempatans.dudi',
            'penempatans.periodePkl',
        ])->first();
        $penempatanAktif = $siswa?->penempatans
            ->where('status', 'disetujui')
            ->sortBy(fn (Penempatan $penempatan): int => match ($penempatan->periodePkl?->status) {
                'berjalan' => 0,
                'pengajuan' => 1,
                'persiapan' => 2,
                'penilaian' => 3,
                default => 4,
            })
            ->first();
        $penempatanDalamProses = $siswa?->penempatans
            ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan'])
            ->sortByDesc('id')
            ->first();
        return view('siswa.pengaturan', compact('user', 'siswa', 'penempatanAktif', 'penempatanDalamProses'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return to_route('siswa.pengaturan')->with('status', 'Kata sandi berhasil diperbarui.');

        return view('siswa.pengaturan', compact('user', 'siswa', 'penempatanAktif', 'penempatanDalamProses'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return to_route('siswa.pengaturan')->with('status', 'Kata sandi berhasil diperbarui.');

    }

    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Ambil data siswa yang terhubung langsung dengan akun user yang login
        $siswa = Siswa::query()
            ->where('user_id', $user->id)
            ->with(['guru.user', 'penempatans.dudi', 'penempatans.periodePkl'])
            ->first();

        if (! $siswa) {
            return redirect()->route('siswa.checkin')
                ->with('warning', 'Akun Anda belum terhubung dengan data profil siswa. Silakan hubungi administrator sekolah.');
        }

        $penempatanAktif = $siswa->penempatans
            ->where('status', 'disetujui')
            ->sortBy(fn (Penempatan $penempatan): int => match ($penempatan->periodePkl?->status) {
                'berjalan' => 0,
                'pengajuan' => 1,
                'persiapan' => 2,
                'penilaian' => 3,
                default => 4,
            })
            ->first();
        $periodeAktif = $penempatanAktif?->periodePkl ?? PeriodePkl::query()
            ->where('status', 'berjalan')
            ->orderByDesc('tanggal_mulai')
            ->first();

        $today = now()->toDateString();

        // Check-in hari ini (PRD K1)
        $todayCheckin = Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->whereDate('tanggal', $today)
            ->when($periodeAktif !== null, fn ($query) => $query->whereDate('tanggal', '>=', $periodeAktif->tanggal_mulai)->whereDate('tanggal', '<=', $periodeAktif->tanggal_selesai), fn ($query) => $query->whereRaw('1 = 0'))
            ->first();

        // Logbook hari ini (PRD L1, L2)
        $todayLogbook = Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->whereDate('tanggal', $today)
            ->when($periodeAktif !== null, fn ($query) => $query->whereDate('tanggal', '>=', $periodeAktif->tanggal_mulai)->whereDate('tanggal', '<=', $periodeAktif->tanggal_selesai), fn ($query) => $query->whereRaw('1 = 0'))
            ->first();

        // Logbook terbaru
        $recentLogbooks = Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->when($periodeAktif !== null, fn ($query) => $query->whereDate('tanggal', '>=', $periodeAktif->tanggal_mulai)->whereDate('tanggal', '<=', $periodeAktif->tanggal_selesai), fn ($query) => $query->whereRaw('1 = 0'))
            ->orderByDesc('tanggal')
            ->take(5)
            ->get();

        // Statistik Kehadiran
        $hariKerja = $penempatanAktif?->hari_kerja ?? [1, 2, 3, 4, 5];
        $tanggalMulai = $penempatanAktif?->periodePkl?->tanggal_mulai;
        $tanggalSelesai = $penempatanAktif?->periodePkl?->tanggal_selesai;
        $hariKerjaTerlewat = 0;

        if ($tanggalMulai && $tanggalMulai->lte(now()->startOfDay())) {
            $tanggalAkhir = $tanggalSelesai && $tanggalSelesai->lt(now()->startOfDay())
                ? $tanggalSelesai
                : now()->startOfDay();

            for ($tanggal = $tanggalMulai->copy(); $tanggal->lte($tanggalAkhir); $tanggal->addDay()) {
                if (in_array($tanggal->dayOfWeekIso, $hariKerja, true)) {
                    $hariKerjaTerlewat++;
                }
            }
        }

        $attendanceQuery = Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->when($penempatanAktif && $tanggalMulai, fn ($query) => $query
                ->whereDate('tanggal', '>=', $tanggalMulai)
                ->whereDate('tanggal', '<=', min($tanggalSelesai?->toDateString() ?? now()->toDateString(), now()->toDateString())), fn ($query) => $query->whereRaw('1 = 0'));
        $totalCheckins = $siswa ? (clone $attendanceQuery)->count() : 0;
        $presentCount = $siswa ? (clone $attendanceQuery)->where('status', 'Hadir')->count() : 0;
        $attendanceRate = $hariKerjaTerlewat > 0 ? min(100, round(($presentCount / $hariKerjaTerlewat) * 100, 1)) : 0;

        // Statistik Logbook
        $periodLogbooks = Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->when($periodeAktif !== null, fn ($query) => $query->whereDate('tanggal', '>=', $periodeAktif->tanggal_mulai)->whereDate('tanggal', '<=', $periodeAktif->tanggal_selesai), fn ($query) => $query->whereRaw('1 = 0'));
        $totalLogbooks = (clone $periodLogbooks)->where('is_draft', false)->count();
        $approvedLogbooks = (clone $periodLogbooks)->where('is_draft', false)->where('status', 'Disetujui')->count();
        $pendingLogbooks = (clone $periodLogbooks)->where('is_draft', false)->where('status', 'Pending')->count();

        return view('siswa.dashboard', compact(
            'siswa',
            'todayCheckin',
            'todayLogbook',
            'recentLogbooks',
            'totalCheckins',
            'presentCount',
            'attendanceRate',
            'totalLogbooks',
            'approvedLogbooks',
            'pendingLogbooks',
            'periodeAktif',
            'penempatanAktif',
            'hariKerja',
            'hariKerjaTerlewat'
        ));
    }
}

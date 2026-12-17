<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('siswa.penempatan-data', compact('siswa', 'penempatan'));
    }

    public function penilaian(Request $request, PenilaianFinalCalculator $calculator): View
    {
        $siswa = $request->user()->siswa()->first();
        $placement = $siswa?->penempatans()
            ->where('status', 'disetujui')
            ->with(['periodePkl', 'dudi:id,nama_dudi'])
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

        $today = now()->toDateString();

        // Check-in hari ini (PRD K1)
        $todayCheckin = Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->where('tanggal', $today)
            ->first();

        // Logbook hari ini (PRD L1, L2)
        $todayLogbook = Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->where('tanggal', $today)
            ->first();

        // Logbook terbaru
        $recentLogbooks = Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('tanggal')
            ->take(5)
            ->get();

        // Statistik Kehadiran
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

        $attendanceQuery = Absensi::query()->where('siswa_id', $siswa?->id);
        if ($penempatanAktif && $tanggalMulai) {
            $attendanceQuery->whereBetween('tanggal', [
                $tanggalMulai->toDateString(),
                min($tanggalSelesai?->toDateString() ?? now()->toDateString(), now()->toDateString()),
            ]);
        }
        $totalCheckins = $siswa ? (clone $attendanceQuery)->count() : 0;
        $presentCount = $siswa ? (clone $attendanceQuery)->where('status', 'Hadir')->count() : 0;
        $attendanceRate = $hariKerjaTerlewat > 0 ? min(100, round(($presentCount / $hariKerjaTerlewat) * 100, 1)) : 0;

        // Statistik Logbook
        $totalLogbooks = $siswa ? Jurnal::query()->where('siswa_id', $siswa->id)->count() : 0;
        $approvedLogbooks = $siswa ? Jurnal::query()->where('siswa_id', $siswa->id)->where('status', 'Disetujui')->count() : 0;
        $pendingLogbooks = $siswa ? Jurnal::query()->where('siswa_id', $siswa->id)->where('status', 'Pending')->count() : 0;

        // Periode Aktif
        $periodeAktif = $penempatanAktif?->periodePkl ?? PeriodePkl::query()
            ->where('status', 'berjalan')
            ->orderByDesc('tanggal_mulai')
            ->first();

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

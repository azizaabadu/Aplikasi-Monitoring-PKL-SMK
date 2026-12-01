<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function penilaian(Request $request): View
    {
        $siswa = $request->user()->siswa()->with(['penilaians', 'dudi'])->first();
        $penilaians = $siswa?->penilaians ?? collect();

        return view('siswa.penilaian', compact('siswa', 'penilaians'));
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Ambil data siswa yang terhubung langsung dengan akun user yang login
        $siswa = Siswa::query()
            ->where('user_id', $user->id)
            ->with(['dudi', 'guru.user', 'penempatans.dudi', 'penempatans.periodePkl'])
            ->first();

        if (! $siswa) {

            return redirect()->route('siswa.checkin')
                ->with('warning', 'Akun Anda belum terhubung dengan data profil siswa. Silakan hubungi administrator sekolah.');

            session()->flash('warning', 'Akun Anda belum terhubung dengan data profil siswa. Silakan hubungi Administrator sekolah.');

            $siswa = null;
        }

        $today = now()->toDateString();
        $penempatanAktif = $siswa->penempatans->sortByDesc('created_at')->first();

        // Check-in hari ini (PRD K1)
        $todayCheckin = $siswa ? Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->where('tanggal', $today)
            ->first() : null;

        // Logbook hari ini (PRD L1, L2)
        $todayLogbook = $siswa ? Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->where('tanggal', $today)
            ->first() : null;

        // Logbook terbaru
        $recentLogbooks = $siswa ? Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('tanggal')
            ->take(5)
            ->get() : collect();

        // Statistik Kehadiran

        $totalCheckins = $siswa ? Absensi::query()->where('siswa_id', $siswa->id)->count() : 0;
        $presentCount = $siswa ? Absensi::query()->where('siswa_id', $siswa->id)->where('status', 'Hadir')->count() : 0;
        $attendanceRate = $totalCheckins > 0 ? round(($presentCount / $totalCheckins) * 100, 1) : 0;

        $penempatanAktif = $siswa?->penempatans
            ->first(fn (Penempatan $penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periodePkl?->status === 'berjalan');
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

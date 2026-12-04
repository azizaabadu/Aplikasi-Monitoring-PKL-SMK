<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\Jurnal;
use App\Models\Jurusan;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return $this->index();
    }

    public function index(): View
    {
        $periodeAktif = PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")
            ->latest('tanggal_mulai')
            ->first() ?? PeriodePkl::query()->latest('tanggal_mulai')->first();

        $penempatans = $periodeAktif
            ? Penempatan::query()->where('periode_pkl_id', $periodeAktif->id)
            : Penempatan::query()->whereRaw('1 = 0');

        $totalPenempatan = (clone $penempatans)->count();
        $penempatanDisetujui = (clone $penempatans)->where('status', 'disetujui')->count();
        $penempatanMenunggu = (clone $penempatans)->where('status', 'menunggu_persetujuan')->count();
        $totalSiswa = Siswa::query()->count();
        $totalDudi = Dudi::query()->where('aktif', true)->count();
        $totalKuotaDudi = $periodeAktif
            ? DudiKuota::query()->where('periode_pkl_id', $periodeAktif->id)->sum('kuota')
            : 0;

        $todayAbsensis = Absensi::query()->whereDate('tanggal', today());
        if ($periodeAktif) {
            $todayAbsensis->whereHas('siswa.penempatans', fn ($query) => $query
                ->where('periode_pkl_id', $periodeAktif->id)
                ->where('status', 'disetujui'));
        }
        $hadirToday = (clone $todayAbsensis)->where('status', 'Hadir')->count();
        $izinSakitToday = (clone $todayAbsensis)->whereIn('status', ['Izin', 'Sakit'])->count();

        $logbookQuery = Jurnal::query()->whereDate('tanggal', today())->where('is_draft', false);
        if ($periodeAktif) {
            $logbookQuery->whereHas('siswa.penempatans', fn ($query) => $query
                ->where('periode_pkl_id', $periodeAktif->id)
                ->where('status', 'disetujui'));
        }
        $logbookToday = $logbookQuery->count();
        $kendalaToday = (clone $todayAbsensis)->whereIn('kondisi', ['kurang_sehat', 'ada_kendala'])->count();
        $needsAttention = (clone $todayAbsensis)
            ->where(function ($query): void {
                $query->whereIn('status', ['Izin', 'Sakit', 'Alfa'])
                    ->orWhereIn('kondisi', ['kurang_sehat', 'ada_kendala']);
            })
            ->with(['siswa:id,nama,kelas,jurusan,dudi_id', 'siswa.dudi:id,nama_dudi'])
            ->latest('updated_at')
            ->take(5)
            ->get();

        $rekapJurusan = Jurusan::query()->orderBy('nama_jurusan')->get()->map(function (Jurusan $jurusan) use ($periodeAktif): array {
            $total = Siswa::query()->where('jurusan', $jurusan->nama_jurusan)->count();
            $penempatanJurusan = Penempatan::query()
                ->where('periode_pkl_id', $periodeAktif?->id)
                ->whereHas('siswa', fn ($query) => $query->where('jurusan', $jurusan->nama_jurusan));

            return [
                'nama' => $jurusan->nama_jurusan,
                'total' => $total,
                'disetujui' => (clone $penempatanJurusan)->where('status', 'disetujui')->count(),
                'menunggu' => (clone $penempatanJurusan)->where('status', 'menunggu_persetujuan')->count(),
                'belum' => max(0, $total - (clone $penempatanJurusan)->count()),
            ];
        });

        $totalAccounts = User::query()->count();
        $activeAccounts = User::query()->where('aktif', true)->count();
        $inactiveAccounts = User::query()->where('aktif', false)->count();

        return view('admin.dashboard', compact(
            'periodeAktif',
            'totalSiswa',
            'totalPenempatan',
            'penempatanDisetujui',
            'penempatanMenunggu',
            'totalDudi',
            'totalKuotaDudi',
            'hadirToday',
            'izinSakitToday',
            'logbookToday',
            'kendalaToday',
            'needsAttention',
            'rekapJurusan',
            'totalAccounts',
            'activeAccounts',
            'inactiveAccounts'
        ));
    }
}

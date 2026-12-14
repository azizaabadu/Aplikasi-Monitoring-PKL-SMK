<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Jurusan;
use App\Models\KunjunganMonitoring;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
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
        $activeDudiIds = DudiSekolah::query()
            ->where('sekolah_id', app(TenantContext::class)->sekolahId())
            ->where('status', 'aktif')
            ->select('dudi_id');
        $totalDudi = Dudi::query()->where('aktif', true)->whereIn('id', $activeDudiIds)->count();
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
        $needsAttention = (clone $todayAbsensis)
            ->whereIn('status', ['Izin', 'Sakit', 'Alfa'])
            ->with([
                'siswa:id,nama,kelas,jurusan,sekolah_id',
                'siswa.penempatans' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->when($periodeAktif !== null, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodeAktif->id))
                    ->latest('id'),
                'siswa.penempatans.dudi:id,nama_dudi',
            ])
            ->latest('updated_at')
            ->take(5)
            ->get();
        $kendalaToday = $needsAttention->count();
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

        $totalAccounts = User::diSekolah()->count();
        $activeAccounts = User::diSekolah()->where('aktif', true)->count();
        $inactiveAccounts = User::diSekolah()->where('aktif', false)->count();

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

    public function monitoringPembimbing(): View
    {
        $periodeAktif = PeriodePkl::query()
            ->where('status', 'berjalan')
            ->latest('tanggal_mulai')
            ->first();
        $activePlacement = fn ($query) => $query
            ->where('status', 'disetujui')
            ->when($periodeAktif !== null, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodeAktif->id));
        $gurus = Guru::query()
            ->with('user:id,name,aktif')
            ->withCount(['siswas as siswa_bimbingan_count' => fn ($query) => $query->whereHas('penempatans', $activePlacement)])
            ->orderBy('nama')
            ->get();
        $kunjunganQuery = KunjunganMonitoring::query()
            ->with(['guru:id,nama,nip', 'siswa:id,nama,kelas,jurusan', 'dudi:id,nama_dudi'])
            ->when($periodeAktif !== null, fn ($query) => $query->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('periode_pkl_id', $periodeAktif->id)
                ->where('status', 'disetujui')))
            ->latest('tanggal');
        $kunjunganCount = (clone $kunjunganQuery)->count();
        $kunjungans = $kunjunganQuery->paginate(15);
        $siswaAktif = Siswa::query()
            ->whereHas('penempatans', $activePlacement)
            ->with([
                'penempatans' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->when($periodeAktif !== null, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodeAktif->id))
                    ->with('periodePkl')
                    ->latest('id'),
                'absensis' => fn ($query) => $query->whereDate('tanggal', today()),
            ])
            ->get();
        $siswaAktifCount = $siswaAktif->count();
        $siswaBelumCheckin = $siswaAktif->filter(function (Siswa $siswa): bool {
            $placement = $siswa->penempatans->first();

            return $placement !== null
                && $placement->periodePkl?->tanggal_mulai?->lte(today())
                && $placement->periodePkl?->tanggal_selesai?->gte(today())
                && in_array(today()->dayOfWeekIso, $placement->hari_kerja ?? [1, 2, 3, 4, 5], true)
                && $siswa->absensis->isEmpty();
        })->count();
        $siswaAdaKendala = $siswaAktif->filter(fn (Siswa $siswa): bool => $siswa->absensis->contains(
            fn ($attendance): bool => in_array($attendance->kondisi, ['kurang_sehat', 'ada_kendala'], true)
                || $attendance->ada_kendala,
        ))->count();

        return view('admin.monitoring-pembimbing', compact(
            'periodeAktif',
            'gurus',
            'kunjungans',
            'kunjunganCount',
            'siswaBelumCheckin',
            'siswaAdaKendala',
            'siswaAktifCount'
        ));
    }
}

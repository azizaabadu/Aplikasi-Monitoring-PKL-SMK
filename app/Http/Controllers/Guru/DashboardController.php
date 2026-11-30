<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $guru = $request->user()->guru;
        $today = today()->toDateString();
        $siswas = $guru
            ? Siswa::query()
                ->where('guru_id', $guru->id)
                ->with([
                    'dudi:id,nama_dudi,alamat',
                    'absensis' => fn ($query) => $query->whereDate('tanggal', $today),
                    'jurnals' => fn ($query) => $query->whereDate('tanggal', $today)->latest(),
                    'penempatans.periodePkl',
                ])
                ->orderBy('nama')
                ->get()
            : collect();

        $expectedToday = $siswas->filter(function (Siswa $siswa): bool {
            $penempatanAktif = $siswa->penempatans->first(
                fn ($penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periodePkl?->status === 'berjalan',
            );
            $periodePkl = $penempatanAktif?->periodePkl;

            return $periodePkl !== null
                && $periodePkl->tanggal_mulai->lte(today())
                && $periodePkl->tanggal_selesai->gte(today())
                && in_array(now()->dayOfWeekIso, $penempatanAktif->hari_kerja ?? [1, 2, 3, 4, 5], true);
        });

        $hadirToday = $expectedToday->filter(
            fn (Siswa $siswa): bool => $siswa->absensis->contains('status', 'Hadir'),
        )->count();
        $pendingJournals = Jurnal::query()
            ->whereIn('siswa_id', $siswas->modelKeys())
            ->where('is_draft', false)
            ->where('status', 'Pending')
            ->count();
        $needsAttention = Absensi::query()
            ->whereIn('siswa_id', $siswas->modelKeys())
            ->whereDate('tanggal', $today)
            ->where(function ($query): void {
                $query->whereIn('status', ['Izin', 'Sakit', 'Alfa'])
                    ->orWhereIn('kondisi', ['kurang_sehat', 'ada_kendala']);
            })
            ->with(['siswa:id,nama,nis,dudi_id', 'siswa.dudi:id,nama_dudi'])
            ->latest('updated_at')
            ->take(5)
            ->get();

        return view('guru.dashboard', [
            'siswas' => $siswas,
            'totalSiswa' => $siswas->count(),
            'expectedToday' => $expectedToday->count(),
            'hadirToday' => $hadirToday,
            'belumAbsen' => max(0, $expectedToday->count() - $hadirToday),
            'pendingJournals' => $pendingJournals,
            'needsAttention' => $needsAttention,
        ]);
    }
}

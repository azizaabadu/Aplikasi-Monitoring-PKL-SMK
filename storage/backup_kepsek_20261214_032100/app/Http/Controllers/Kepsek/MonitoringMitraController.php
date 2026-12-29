<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class MonitoringMitraController extends Controller
{
    public function monitoring(Request $request)
    {
        $daftarPeriode = DB::table('periode_pkl')
            ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'pengajuan' THEN 1 WHEN LOWER(status) = 'persiapan' THEN 2 WHEN LOWER(status) = 'penilaian' THEN 3 ELSE 4 END")
            ->orderByDesc('tanggal_mulai')
            ->get();

        $periodeAktif = $request->filled('periode_id')
            ? $daftarPeriode->firstWhere('id', (int) $request->periode_id)
            : $daftarPeriode->first();

        $today = Carbon::today()->toDateString();

        $siswaIds = $periodeAktif
            ? DB::table('penempatans')
                ->where('periode_pkl_id', $periodeAktif->id)
                ->whereIn('status', ['disetujui', 'disetujui_kepsek', 'disetujui_dan_terkunci'])
                ->pluck('siswa_id')
            : collect();

        $todayAbsensi = Absensi::with(['siswa.dudi', 'siswa.guru'])
            ->whereIn('siswa_id', $siswaIds)
            ->whereDate('tanggal', $today)
            ->get();

        $stats = [
            'total_absen' => $todayAbsensi->count(),
            'hadir'       => $todayAbsensi->filter(fn ($a) => strtolower((string) $a->status) === 'hadir')->count(),
            'izin'        => $todayAbsensi->filter(fn ($a) => strtolower((string) $a->status) === 'izin')->count(),
            'sakit'       => $todayAbsensi->filter(fn ($a) => strtolower((string) $a->status) === 'sakit')->count(),
            'kendala'     => $todayAbsensi->filter(function ($a) {
                $k = strtolower((string) ($a->kondisi ?? ''));
                return ! empty($a->ada_kendala) || in_array($k, ['ada_kendala', 'ada kendala', 'kurang_sehat', 'kurang sehat'], true);
            })->count(),
        ];

        $kendalaList = $todayAbsensi->filter(function ($a) {
            $s = strtolower((string) ($a->status ?? ''));
            $k = strtolower((string) ($a->kondisi ?? ''));
            return in_array($s, ['sakit', 'izin', 'alpa', 'alpha'], true)
                || ! empty($a->ada_kendala)
                || in_array($k, ['ada_kendala', 'ada kendala', 'kurang_sehat', 'kurang sehat'], true);
        })->values();

        $absensis = Absensi::with(['siswa.dudi'])
            ->whereIn('siswa_id', $siswaIds)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->paginate(20)
            ->withQueryString();

        return view('kepsek.monitoring', compact(
            'daftarPeriode',
            'periodeAktif',
            'stats',
            'kendalaList',
            'absensis'
        ));
    }

    public function mitra(Request $request)
    {
        $daftarPeriode = DB::table('periode_pkl')
            ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'pengajuan' THEN 1 WHEN LOWER(status) = 'persiapan' THEN 2 WHEN LOWER(status) = 'penilaian' THEN 3 ELSE 4 END")
            ->orderByDesc('tanggal_mulai')
            ->get();

        $periodeAktif = $request->filled('periode_id')
            ? $daftarPeriode->firstWhere('id', (int) $request->periode_id)
            : $daftarPeriode->first();

        $periodeId = $periodeAktif?->id;

        $totalDayaTampung = ($periodeId && Schema::hasTable('dudi_kuotas'))
            ? (int) DB::table('dudi_kuotas')->where('periode_pkl_id', $periodeId)->sum('kuota')
            : 0;

        $totalTerisi = $periodeId
            ? (int) DB::table('penempatans')
                ->where('periode_pkl_id', $periodeId)
                ->whereNotIn('status', ['belum_ditempatkan', 'ditolak_dudi'])
                ->count()
            : 0;

        $stats = [
            'total_mitra'        => Dudi::count(),
            'mitra_aktif'        => Dudi::where('aktif', true)->count(),
            'total_daya_tampung' => $totalDayaTampung,
            'total_terisi'       => $totalTerisi,
        ];

        $dudis = Dudi::withCount(['siswas' => function ($q) use ($periodeId) {
            if ($periodeId) {
                $q->whereHas('penempatans', function ($pq) use ($periodeId) {
                    $pq->where('periode_pkl_id', $periodeId)
                       ->whereNotIn('status', ['belum_ditempatkan', 'ditolak_dudi']);
                });
            }
        }])
            ->orderByDesc('aktif')
            ->orderBy('nama_dudi')
            ->paginate(12)
            ->withQueryString();

        return view('kepsek.mitra', compact(
            'daftarPeriode',
            'periodeAktif',
            'stats',
            'dudis'
        ));
    }

    public function pengaturan(Request $request)
    {
        return view('kepsek.pengaturan', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi akun Kepala Sekolah berhasil diperbarui.');
    }
}

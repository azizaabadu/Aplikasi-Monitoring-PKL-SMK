<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckinController extends Controller
{
    private const GEOFENCE_RADIUS_METERS = 5;

    public function index(Request $request): View
    {
        $user = $request->user();
        $siswa = Siswa::query()
            ->where('user_id', $user->id)
            ->with(['dudi', 'guru.user', 'penempatans.dudi', 'penempatans.guru.user', 'penempatans.periodePkl'])
            ->first();

        if (! $siswa) {
            session()->flash('warning', 'Akun Anda belum terhubung dengan data profil siswa. Silakan hubungi Administrator sekolah.');
        }

        $penempatanAktif = $siswa?->penempatans
            ->first(fn ($penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periodePkl?->status === 'berjalan');
        $officeLocation = $penempatanAktif
            ? DB::table('dudi_locations')->where('dudi_id', $penempatanAktif->dudi_id)->first()
            : null;
        $radiusMeters = self::GEOFENCE_RADIUS_METERS;
        $hariKerja = $penempatanAktif?->hari_kerja ?? [1, 2, 3, 4, 5];
        $isHariKerja = in_array(now()->dayOfWeekIso, $hariKerja, true);

        $today = now()->toDateString();
        $todayCheckin = $siswa ? Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->where('tanggal', $today)
            ->first() : null;

        $monthStart = now()->startOfMonth();
        $attendanceThisMonth = $siswa ? Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->whereBetween('tanggal', [$monthStart->toDateString(), $monthStart->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('tanggal')
            ->get() : collect();
        $attendanceQuery = Absensi::query()->where('siswa_id', $siswa?->id ?? 0);
        $presentCount = (clone $attendanceQuery)->where('status', 'Hadir')->count();
        $permitCount = (clone $attendanceQuery)->whereIn('status', ['Izin', 'Sakit'])->count();
        $totalDays = (clone $attendanceQuery)->count();
        $attendanceHistory = (clone $attendanceQuery)
            ->orderByDesc('tanggal')
            ->paginate(10, ['*'], 'presensi_page');

        // Kalender
        $attendanceByDate = $attendanceThisMonth->keyBy(
            fn (Absensi $r): string => Carbon::parse($r->tanggal)->toDateString()
        );
        $attendanceDays = array_fill(0, $monthStart->dayOfWeekIso - 1, null);

        for ($day = 1; $day <= $monthStart->daysInMonth; $day++) {
            $date = $monthStart->copy()->day($day);
            $record = $attendanceByDate->get($date->toDateString());

            $attendanceDays[] = [
                'day' => $day,
                'date' => $date->toDateString(),
                'status' => $record?->status,
                'kondisi' => $record?->kondisi,
                'jam_masuk' => $record?->jam_masuk,
                'is_today' => $date->isToday(),
            ];
        }

        while (count($attendanceDays) % 7 !== 0) {
            $attendanceDays[] = null;
        }

        $expectedWorkdays = 0;
        $startDate = $penempatanAktif?->periodePkl?->tanggal_mulai;
        $endDate = $penempatanAktif?->periodePkl?->tanggal_selesai;

        if ($startDate && $startDate->lte(now()->startOfDay())) {
            $lastExpectedDate = $endDate && $endDate->lt(now()->startOfDay())
                ? $endDate
                : now()->startOfDay();

            for ($date = $startDate->copy(); $date->lte($lastExpectedDate); $date->addDay()) {
                if (in_array($date->dayOfWeekIso, $hariKerja, true)) {
                    $expectedWorkdays++;
                }
            }
        }

        $attendanceRate = $expectedWorkdays > 0 ? min(100, round(($presentCount / $expectedWorkdays) * 100, 1)) : 0;

        return view('siswa.checkin', compact(
            'siswa',
            'penempatanAktif',
            'officeLocation',
            'radiusMeters',
            'todayCheckin',
            'attendanceHistory',
            'attendanceDays',
            'presentCount',
            'permitCount',
            'totalDays',
            'attendanceRate',
            'hariKerja',
            'isHariKerja'
        ));
    }

    /**
     * Simpan Check-in Harian Siswa (PRD K1)
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Hadir,Izin,Sakit'],
            'kondisi' => ['required', 'in:baik,kurang_sehat'],
            'ada_kendala' => ['sometimes', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => 'Pilih status kehadiran Anda hari ini.',
            'kondisi.required' => 'Pilih kondisi kesehatan Anda hari ini.',
        ]);

        $user = $request->user();
        $siswa = Siswa::query()->where('user_id', $user->id)->first();

        if (! $siswa) {
            return back()->with('error', 'Profil siswa tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        $penempatanAktif = $siswa->penempatans()
            ->with(['dudi', 'periodePkl'])
            ->where('status', 'disetujui')
            ->whereHas('periodePkl', fn ($query) => $query->where('status', 'berjalan'))
            ->first();

        if ($penempatanAktif && ! in_array(now()->dayOfWeekIso, $penempatanAktif->hari_kerja ?? [1, 2, 3, 4, 5], true)) {
            return back()->with('error', 'Hari ini tidak termasuk jadwal masuk magang Anda.');
        }

        $today = now()->toDateString();
        $nowTime = now()->format('H:i:s');

        $attendance = Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->whereDate('tanggal', $today)
            ->first() ?? new Absensi([
                'siswa_id' => $siswa->id,
                'tanggal' => $today,
            ]);
        $attendance->fill([
            'jam_masuk' => $validated['status'] === 'Hadir' ? ($attendance->jam_masuk ?? $nowTime) : null,
            'jam_pulang' => $validated['status'] === 'Hadir' ? $attendance->jam_pulang : null,
            'status' => $validated['status'],
            'kondisi' => $validated['kondisi'],
            'ada_kendala' => (bool) ($validated['ada_kendala'] ?? false),
            'catatan' => $validated['catatan'] ?? null,
            'lokasi' => $penempatanAktif?->dudi?->nama_dudi ?? $siswa->dudi?->nama_dudi ?? 'Lokasi PKL',
        ]);
        $attendance->save();

        return back()->with('status', 'Check-in kehadiran dan kondisi hari ini berhasil dicatat.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $siswa = Siswa::query()->where('user_id', $request->user()->id)->first();

        if ($siswa === null) {
            return back()->with('error', 'Profil siswa tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        DB::transaction(function () use ($siswa): void {
            $attendance = Absensi::query()
                ->where('siswa_id', $siswa->id)
                ->whereDate('tanggal', today())
                ->lockForUpdate()
                ->first();

            abort_if($attendance === null, 404, 'Presensi masuk hari ini belum ditemukan.');
            abort_unless($attendance->status === 'Hadir' && $attendance->jam_masuk !== null, 409);
            abort_if($attendance->jam_pulang !== null, 409, 'Absen pulang hari ini sudah tercatat.');

            $attendance->update(['jam_pulang' => now()->format('H:i:s')]);
        });

        return back()->with('status', 'Absen pulang berhasil dicatat.');
    }
}

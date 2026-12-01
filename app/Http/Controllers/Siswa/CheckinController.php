<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckinController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $siswa = Siswa::query()
            ->where('user_id', $user->id)
            ->with(['dudi', 'guru.user', 'penempatans.periodePkl'])
            ->first();

        if (! $siswa) {
            session()->flash('warning', 'Akun Anda belum terhubung dengan data profil siswa. Silakan hubungi administrator sekolah.');
        $penempatanAktif = $siswa?->penempatans
            ->first(fn ($penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periodePkl?->status === 'berjalan');
        $hariKerja = $penempatanAktif?->hari_kerja ?? [1, 2, 3, 4, 5];
        $isHariKerja = in_array(now()->dayOfWeekIso, $hariKerja, true)
        $today = now()->toDateString();
        $todayCheckin = $siswa ? Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->where('tanggal', $today)
            ->first() : null;

        $monthStart = now()->startOfMonth();
        $attendance = $siswa ? Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('tanggal')
            ->get() : collect();

        // Kalender
        $attendanceByDate = $attendance->keyBy(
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

        $presentCount = $attendance->where('status', 'Hadir')->count();
        $permitCount = $attendance->whereIn('status', ['Izin', 'Sakit'])->count();
        $totalDays = $attendance->count();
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
            'todayCheckin',
            'attendance',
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
        $user = $request->user();
        $siswa = Siswa::query()->with('dudi')->where('user_id', $user->id)->first();

        if (! $siswa) {
            return back()->with('error', 'Profil siswa tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:masuk,pulang'],
            'status' => ['required_if:action,masuk', 'nullable', 'in:Hadir,Izin,Sakit'],
            'kondisi' => ['required_if:action,masuk', 'nullable', 'in:baik,kurang_sehat,ada_kendala'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'foto' => ['required_if:action,pulang', 'required_if:status,Hadir', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'latitude' => ['required_if:action,pulang', 'required_if:status,Hadir', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_if:action,pulang', 'required_if:status,Hadir', 'nullable', 'numeric', 'between:-180,180'],
        ], [
            'foto.required_if' => 'Foto bukti kehadiran wajib dilampirkan untuk status hadir.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
            'latitude.required' => 'Lokasi GPS belum terbaca. Aktifkan lokasi lalu coba lagi.',
            'longitude.required' => 'Lokasi GPS belum terbaca. Aktifkan lokasi lalu coba lagi.',
        ]);

        $needsGeofence = $validated['action'] === 'pulang' || $validated['status'] === 'Hadir';

        if ($needsGeofence && (! $siswa->dudi || $siswa->dudi->latitude === null || $siswa->dudi->longitude === null)) {
            return back()->with('error', 'Lokasi mitra belum diatur sekolah. Silakan hubungi guru pembimbing.');
        }

        if ($needsGeofence) {
            $distance = $this->distanceInMeters(
                (float) $siswa->dudi->latitude,
                (float) $siswa->dudi->longitude,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            );

            if ($distance > $siswa->dudi->radius_presensi) {
                throw ValidationException::withMessages([
                    'latitude' => 'Anda berada '.round($distance).' meter dari lokasi mitra. Batas presensi adalah '.$siswa->dudi->radius_presensi.' meter.',
                ]);
            }
        if (!$siswa) {
            return back()->with('error', 'Profil siswa tidak ditemukan atau belum terhubung dengan akun Anda.');

        if (! $siswa) {
            return back()->with('error', 'Profil siswa tidak ditemukan.');
        }

        $penempatanAktif = $siswa->penempatans()
            ->with('periodePkl')
            ->where('status', 'disetujui')
            ->whereHas('periodePkl', fn ($query) => $query->where('status', 'berjalan'))
            ->first();

        if ($penempatanAktif && ! in_array(now()->dayOfWeekIso, $penempatanAktif->hari_kerja ?? [1, 2, 3, 4, 5], true)) {
            return back()->with('error', 'Hari ini tidak termasuk jadwal masuk magang Anda.');
        }

        $today = now()->toDateString();
        $absensi = Absensi::query()->firstOrNew([
            'siswa_id' => $siswa->id,
            'tanggal' => $today,
        ]);

        if ($validated['action'] === 'pulang') {
            if (! $absensi->exists || $absensi->status !== 'Hadir') {
                return back()->with('error', 'Lakukan check-in hadir terlebih dahulu sebelum check-out.');
            }

            if ($absensi->jam_pulang !== null) {
                return back()->with('error', 'Check-out hari ini sudah tercatat.');
            }

            $absensi->jam_pulang = now()->format('H:i:s');
            $absensi->foto_pulang = $request->file('foto')->store('presensi', 'local');
            $absensi->latitude_pulang = $validated['latitude'];
            $absensi->longitude_pulang = $validated['longitude'];
            $absensi->save();

            return redirect()->route('siswa.checkin')->with('status', 'Check-out berhasil disimpan.');
        }

        $absensi->fill([
            'jam_masuk' => now()->format('H:i:s'),
            'status' => $validated['status'],
            'kondisi' => $validated['kondisi'],
            'catatan' => $validated['catatan'] ?? null,
            'lokasi' => $siswa->dudi->nama_dudi,
            'foto_selifie' => $request->file('foto')?->store('presensi', 'local'),
            'latitude_masuk' => $validated['latitude'] ?? null,
            'longitude_masuk' => $validated['longitude'] ?? null,
        ])->save();

        return redirect()->route('siswa.checkin')->with('status', 'Check-in kehadiran berhasil disimpan.');
    }

    private function distanceInMeters(float $startLatitude, float $startLongitude, float $endLatitude, float $endLongitude): float
    {
        $earthRadius = 6371000;
        $latitudeDelta = deg2rad($endLatitude - $startLatitude);
        $longitudeDelta = deg2rad($endLongitude - $startLongitude);
        $distance = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($startLatitude)) * cos(deg2rad($endLatitude)) * sin($longitudeDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($distance), sqrt(1 - $distance));
    }
}
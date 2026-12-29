<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CheckinController extends Controller
{
    private const GEOFENCE_RADIUS_METERS = 15;
    public function index(Request $request): View
    {
        $user = $request->user();
        $siswa = Siswa::query()
            ->where('user_id', $user->id)
            ->with(['guru.user', 'penempatans.dudi', 'penempatans.guru.user', 'penempatans.periodePkl'])
            ->first();

        if (! $siswa) {
            session()->flash('warning', 'Akun Anda belum terhubung dengan data profil siswa. Silakan hubungi Administrator sekolah.');
        }

        $penempatanAktif = $siswa?->penempatans
            ->first(fn ($penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periodePkl?->status === 'berjalan');
        $officeLocation = $penempatanAktif
            ? $this->officeLocationForDudi((int) $penempatanAktif->dudi_id)
            : null;
        $temporaryOfficeLocation = (bool) ($officeLocation->is_temporary_test_coordinate ?? false);
        $radiusMeters = self::GEOFENCE_RADIUS_METERS;
        $hariKerja = $penempatanAktif?->hari_kerja ?? [1, 2, 3, 4, 5];
        $isHariKerja = in_array(now()->dayOfWeekIso, $hariKerja, true);

        $today = now()->toDateString();
        $todayCheckin = $siswa ? Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->whereDate('tanggal', $today)
            ->first() : null;

        $monthStart = now()->startOfMonth();
        $attendanceThisMonth = $siswa ? Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->whereDate('tanggal', '>=', $monthStart)
            ->whereDate('tanggal', '<=', $monthStart->copy()->endOfMonth())
            ->orderByDesc('tanggal')
            ->get() : collect();
        $attendanceHistory = Absensi::query()
            ->where('siswa_id', $siswa?->id ?? 0)
            ->orderByDesc('tanggal')
            ->paginate(10, ['*'], 'presensi_page');
        $attendanceQuery = Absensi::query()->where('siswa_id', $siswa?->id ?? 0);
        $startDate = $penempatanAktif?->periodePkl?->tanggal_mulai;
        $endDate = $penempatanAktif?->periodePkl?->tanggal_selesai;

        if ($startDate && $endDate) {
            $attendanceQuery->whereDate('tanggal', '>=', $startDate)
                ->whereDate('tanggal', '<=', min($endDate->toDateString(), $today));
        } else {
            $attendanceQuery->whereRaw('1 = 0');
        }

        $presentCount = (clone $attendanceQuery)->where('status', 'Hadir')->count();
        $permitCount = (clone $attendanceQuery)->whereIn('status', ['Izin', 'Sakit'])->count();
        $totalDays = (clone $attendanceQuery)->count();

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
            'temporaryOfficeLocation',
            'radiusMeters',
            'todayCheckin',
            'attendanceHistory',
            'attendanceDays',
            'presentCount',
            'permitCount',
            'totalDays',
            'attendanceRate',
            'expectedWorkdays',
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
        $siswa = Siswa::query()->where('user_id', $user->id)->first();

        if (! $siswa) {
            return back()->with('error', 'Profil siswa tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Hadir,Izin,Sakit'],
            'kondisi' => ['required', 'in:baik,kurang_sehat'],
            'ada_kendala' => ['sometimes', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
 fitur-ui-siswa
            'foto_selifie' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
            'latitude' => ['exclude_unless:status,Hadir', 'required_if:status,Hadir', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['exclude_unless:status,Hadir', 'required_if:status,Hadir', 'nullable', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['exclude_unless:status,Hadir', 'required_if:status,Hadir', 'nullable', 'numeric', 'min:0', 'max:10000'],
            'location_checked_at' => ['exclude_unless:status,Hadir', 'required_if:status,Hadir', 'nullable', 'integer'],
        ], [
            'status.required' => 'Pilih status kehadiran Anda hari ini.',
            'kondisi.required' => 'Pilih kondisi fisik/keadaan Anda hari ini.',
            'foto_selifie.required_with' => 'Ambil foto selfie melalui kamera sebelum menyimpan presensi Hadir.',


            'foto_selifie' => ['required_if:status,Hadir', 'required_with:latitude,longitude,accuracy_meters,location_checked_at', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'latitude' => ['required_if:status,Hadir', 'required_with:foto_selifie,longitude,accuracy_meters,location_checked_at', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_if:status,Hadir', 'required_with:foto_selifie,latitude,accuracy_meters,location_checked_at', 'nullable', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['required_if:status,Hadir', 'required_with:foto_selifie,latitude,longitude,location_checked_at', 'nullable', 'numeric', 'min:0', 'max:10000'],
            'location_checked_at' => ['required_if:status,Hadir', 'required_with:foto_selifie,latitude,longitude,accuracy_meters', 'nullable', 'integer'],
 main
            'foto_selifie' => ['required_if:status,Hadir', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'latitude' => ['required_if:status,Hadir', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_if:status,Hadir', 'nullable', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['required_if:status,Hadir', 'nullable', 'numeric', 'min:0', 'max:10000'],
            'location_checked_at' => ['required_if:status,Hadir', 'nullable', 'integer'],
        ], [
            'status.required' => 'Pilih status kehadiran Anda hari ini.',
            'kondisi.required' => 'Pilih kondisi kesehatan Anda hari ini.',
            'foto_selifie.required_if' => 'Ambil foto selfie melalui kamera sebelum menyimpan presensi Hadir.',
            'foto_selifie.required_with' => 'Ambil foto selfie melalui kamera sebelum menyimpan presensi Hadir.',
        ]);

        $penempatanAktif = $siswa->penempatans()
            ->with(['dudi', 'periodePkl'])
            ->where('status', 'disetujui')
            ->whereHas('periodePkl', fn ($query) => $query->where('status', 'berjalan'))
            ->first();

        if ($penempatanAktif && ! in_array(now()->dayOfWeekIso, $penempatanAktif->hari_kerja ?? [1, 2, 3, 4, 5], true)) {
            return back()->with('error', 'Hari ini tidak termasuk jadwal masuk magang Anda.');
        }

        $locationText = $penempatanAktif?->dudi?->nama_dudi ?? 'Lokasi PKL';

        if ($validated['status'] === 'Hadir') {
            $location = $this->validateAttendanceLocation($validated, $penempatanAktif?->dudi_id);
            $locationText = sprintf(
                '%s (%.6f, %.6f; akurasi ±%.0f m)',
                $locationText,
                $location['latitude'],
                $location['longitude'],
                $location['accuracy'],
            );
        }

        $today = now()->toDateString();
        $nowTime = now()->format('H:i:s');
        $todayAttendance = Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->whereDate('tanggal', $today)
            ->first();
        $previousSelfiePath = $todayAttendance?->foto_selifie;
        $selfiePath = $request->hasFile('foto_selifie')
            ? $request->file('foto_selifie')->store('absensi', 'local')
            : $previousSelfiePath;

        Absensi::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'tanggal' => $today,
            ],
            [
                'jam_masuk' => $nowTime,
                'status' => $validated['status'],
                'kondisi' => $validated['kondisi'],
                'catatan' => $validated['catatan'] ?? null,
                'lokasi' => $locationText,
                'foto_selifie' => $selfiePath,
                'sekolah_id' => $penempatanAktif?->sekolah_id ?? $siswa->sekolah_id,
                'periode_pkl_id' => $penempatanAktif?->periode_pkl_id,
                'dudi_id' => $penempatanAktif?->dudi_id,
            ]
        );
        $attendance = $todayAttendance ?? new Absensi([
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
            'lokasi' => $locationText,
            'foto_selifie' => $selfiePath,
            'sekolah_id' => $penempatanAktif?->sekolah_id ?? $siswa->sekolah_id,
            'periode_pkl_id' => $penempatanAktif?->periode_pkl_id,
            'dudi_id' => $penempatanAktif?->dudi_id,
        ]);
        $attendance->save();


        if ($request->hasFile('foto_selifie') && $previousSelfiePath) {
            Storage::disk('local')->delete($previousSelfiePath);
        }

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

    public function foto(Request $request, Absensi $absensi): BinaryFileResponse
    {
        $siswaId = $request->user()->siswa()->value('id');
        abort_unless($siswaId !== null && (int) $absensi->siswa_id === (int) $siswaId, 403);
        abort_unless($absensi->foto_selifie !== null, 404);

        foreach (['local', 'public'] as $diskName) {
            if (Storage::disk($diskName)->exists($absensi->foto_selifie)) {
                $path = Storage::disk($diskName)->path($absensi->foto_selifie);
                abort_unless(is_file($path), 404);

                return response()->file($path, ['Content-Disposition' => 'inline']);
            }
        }

        abort(404);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{latitude: float, longitude: float, accuracy: float}
     */
    private function validateAttendanceLocation(array $validated, ?int $dudiId): array
    {
        if (! $dudiId) {
            throw ValidationException::withMessages([
                'latitude' => 'Penempatan DUDI aktif belum tersedia. Hubungi admin sekolah sebelum mengisi presensi Hadir.',
            ]);
        }

        $officeLocation = $this->officeLocationForDudi($dudiId);

        if (! $officeLocation) {
            throw ValidationException::withMessages([
                'latitude' => 'Titik koordinat kantor DUDI belum disetel. Minta pembimbing DUDI menyimpannya melalui menu Pengaturan.',
            ]);
        }

        $checkedAt = (int) $validated['location_checked_at'];

        if ($checkedAt < now()->subMinute()->timestamp || $checkedAt > now()->addSeconds(5)->timestamp) {
            throw ValidationException::withMessages([
                'latitude' => 'Pemeriksaan lokasi sudah kedaluwarsa. Periksa lokasi sekali lagi sebelum mengirim presensi.',
            ]);
        }

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $distance = $this->distanceInMeters(
            (float) $officeLocation->latitude,
            (float) $officeLocation->longitude,
            $latitude,
            $longitude,
        );

        if ($distance > self::GEOFENCE_RADIUS_METERS) {
            throw ValidationException::withMessages([
                'latitude' => 'Lokasi Anda sekitar '.round($distance).' meter dari kantor DUDI. Presensi Hadir hanya bisa dikirim dalam radius '.self::GEOFENCE_RADIUS_METERS.' meter.',
            ]);
        }

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy' => (float) $validated['accuracy_meters'],
        ];
    }

    private function officeLocationForDudi(int $dudiId): ?object
    {
        if (! Schema::hasTable('dudi_locations')) {
            return null;
        }
        return DB::table('dudi_locations')->where('dudi_id', $dudiId)->first();

        $officeLocation = DB::table('dudi_locations')->where('dudi_id', $dudiId)->first();

        if ($officeLocation) {
            return $officeLocation;
        }

        return null;
    }

    private function distanceInMeters(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $earthRadiusMeters = 6_371_000;
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return $earthRadiusMeters * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

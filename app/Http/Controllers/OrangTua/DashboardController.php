<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\OrangTua;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use App\Support\PenilaianFinalCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Helper to load student data associated with this parent.
     */
    protected function getParentChildrenData(Request $request, ?string $attendanceMonth = null, ?string $attendanceDate = null): array
    {
        $user = $request->user();
        if (! $user) {
            return [
                'anakAnak' => collect(),
                'namaOrangTua' => 'Wali Murid',
                'periodeAktif' => null,
                'selectedMonth' => today()->format('Y-m'),
                'firstAvailableMonth' => today()->format('Y-m'),
                'lastAvailableMonth' => today()->format('Y-m'),
                'previousMonth' => null,
                'nextMonth' => null,
            ];
        }

        $periodeOptions = PeriodePkl::query()->orderByDesc('tanggal_mulai')->get();
        $selectedPeriodeId = $request->query('periode_id', $request->session()->get('orangtua_periode_id'));
        $periodeAktif = $periodeOptions->firstWhere('id', (int) $selectedPeriodeId)
            ?? $periodeOptions->firstWhere('status', 'berjalan')
            ?? $periodeOptions->first();

        if ($request->query->has('periode_id') && $periodeAktif) {
            $request->session()->put('orangtua_periode_id', $periodeAktif->id);
        }
        $referenceDate = $periodeAktif
            ? ($periodeAktif->tanggal_mulai->gt(today())
                ? $periodeAktif->tanggal_mulai->copy()
                : ($periodeAktif->tanggal_selesai->lt(today())
                    ? $periodeAktif->tanggal_selesai->copy()
                    : today()))
            : today();
        $firstAvailableMonth = ($periodeAktif?->tanggal_mulai ?? $referenceDate)->copy()->startOfMonth();
        $lastAvailableMonth = $referenceDate->copy()->startOfMonth();
        $firstAvailableDate = $periodeAktif?->tanggal_mulai ?? $referenceDate;
        $lastAvailableDate = $referenceDate;
        $selectedMonthDate = $attendanceMonth
            ? Carbon::createFromFormat('!Y-m', $attendanceMonth)
            : $lastAvailableMonth->copy();

        if ($selectedMonthDate->lt($firstAvailableMonth) || $selectedMonthDate->gt($lastAvailableMonth)) {
            throw ValidationException::withMessages([
                'bulan' => 'Bulan yang dipilih berada di luar periode PKL yang tersedia.',
            ]);
        }

        $selectedMonth = $selectedMonthDate->format('Y-m');
        $selectedDate = $attendanceDate
            ? Carbon::createFromFormat('!Y-m-d', $attendanceDate)
            : (today()->format('Y-m') === $selectedMonth ? today()->copy() : null);

        if ($selectedDate && (
            $selectedDate->format('Y-m') !== $selectedMonth
            || $selectedDate->lt($firstAvailableDate)
            || $selectedDate->gt($lastAvailableDate)
        )) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal yang dipilih berada di luar bulan atau periode PKL yang tersedia.',
            ]);
        }

        $monthStart = $selectedMonthDate->copy()->startOfMonth();
        $monthEnd = $selectedMonthDate->copy()->endOfMonth();
        $activityStart = $periodeAktif?->tanggal_mulai ?? $monthStart;
        $activityEnd = $periodeAktif?->tanggal_selesai ?? $monthEnd;
        $periodeId = $periodeAktif?->id ?? 0;
        $previousMonth = $selectedMonthDate->gt($firstAvailableMonth)
            ? $selectedMonthDate->copy()->subMonth()->format('Y-m')
            : null;
        $nextMonth = $selectedMonthDate->lt($lastAvailableMonth)
            ? $selectedMonthDate->copy()->addMonth()->format('Y-m')
            : null;

        $profiles = $user
            ->orangTua()
            ->with([
                'siswa' => function (BelongsTo $relation) use ($activityStart, $activityEnd, $periodeId): void {
                    $relation->getQuery()
                        ->with([
                            'user:id,name',
                            'guru:id,user_id,nama,kontak,nip',
                            'guru.user:id,name,peran,aktif',
                            'penempatans.dudi:id,user_id,nama_dudi,bidang_usaha,alamat,kontak,pimpinan',
                            'penempatans.dudi.user:id,name,peran,aktif',
                            'penempatans.dudi.users:id,name,peran,aktif',
                            'penempatans.periodePkl',
                            'penilaians' => fn (Relation $assessmentQuery) => $assessmentQuery
                                ->where('periode_pkl_id', $periodeId),
                            'absensis' => fn ($attendanceQuery) => $attendanceQuery
                                ->whereBetween('tanggal', [$activityStart->toDateString(), $activityEnd->toDateString()])
                                ->orderByDesc('tanggal'),
                            'jurnals' => fn ($journalQuery) => $journalQuery
                                ->where('is_draft', false)
                                ->whereBetween('tanggal', [$activityStart->toDateString(), $activityEnd->toDateString()])
                                ->latest('tanggal'),
                        ])
                        ->withCount([
                            'jurnals as jurnals_count' => fn (Builder $journalQuery) => $journalQuery
                                ->where('is_draft', false)
                                ->whereBetween('tanggal', [$activityStart->toDateString(), $activityEnd->toDateString()]),
                            'jurnals as jurnals_disetujui_count' => fn (Builder $journalQuery) => $journalQuery
                                ->where('status', 'Disetujui')
                                ->where('is_draft', false)
                                ->whereBetween('tanggal', [$activityStart->toDateString(), $activityEnd->toDateString()]),
                            'jurnals as jurnals_menunggu_count' => fn (Builder $journalQuery) => $journalQuery
                                ->where('status', 'Pending')
                                ->where('is_draft', false)
                                ->whereBetween('tanggal', [$activityStart->toDateString(), $activityEnd->toDateString()]),
                            'jurnals as jurnals_ditolak_count' => fn (Builder $journalQuery) => $journalQuery
                                ->where('status', 'Ditolak')
                                ->where('is_draft', false)
                                ->whereBetween('tanggal', [$activityStart->toDateString(), $activityEnd->toDateString()]),
                        ]);
                },
            ])
            ->get()
            ->filter(fn (OrangTua $profile): bool => $profile->siswa !== null);
        $feedbackByStudentId = DudiFeedback::query()
            ->whereIn('siswa_id', $profiles->pluck('siswa_id'))
            ->where(function (Builder $feedbackQuery): void {
                $feedbackQuery
                    ->where('kategori', 'Apresiasi')
                    ->orWhere(function (Builder $actionableFeedbackQuery): void {
                        $actionableFeedbackQuery
                            ->whereIn('kategori', ['Saran perbaikan', 'Pelanggaran'])
                            ->whereIn('status', ['sedang ditindaklanjuti', 'selesai']);
                    });
            })
            ->with('dudi:id,nama_dudi')
            ->latest()
            ->get()
            ->groupBy('siswa_id');
        $nilaiDirilis = $periodeAktif?->nilai_dirilis_at !== null
            || (bool) $periodeAktif?->nilai_dirilis;
        $dudiMessagingAvailable = $periodeAktif !== null
            && $periodeAktif->status === 'berjalan'
            && $periodeAktif->tanggal_mulai?->lte(today())
            && $periodeAktif->tanggal_selesai?->gte(today());
        $finalGradeCalculator = app(PenilaianFinalCalculator::class);

        $anakAnak = $profiles
            ->map(function (OrangTua $profile) use ($monthStart, $selectedMonth, $selectedDate, $firstAvailableDate, $lastAvailableDate, $periodeAktif, $nilaiDirilis, $feedbackByStudentId, $finalGradeCalculator, $dudiMessagingAvailable): array {
                $student = $profile->siswa;
                $attendance = $student->absensis;
                $penempatanAktif = $student->penempatans
                    ->first(fn ($penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periode_pkl_id === $periodeAktif?->id);
                $hariKerja = $penempatanAktif?->hari_kerja ?? [1, 2, 3, 4, 5];
                $attendanceByDate = $attendance->keyBy(
                    fn (Absensi $record): string => Carbon::parse($record->tanggal)->toDateString(),
                );
                $attendanceDays = array_fill(0, $monthStart->dayOfWeekIso - 1, null);

                for ($day = 1; $day <= $monthStart->daysInMonth; $day++) {
                    $date = $monthStart->copy()->day($day);
                    $record = $attendanceByDate->get($date->toDateString());
                    $isAvailable = ! $date->lt($firstAvailableDate) && ! $date->gt($lastAvailableDate);
                    $isWorkday = $penempatanAktif !== null && in_array($date->dayOfWeekIso, $hariKerja, true);
                    $statusLabel = $record?->status
                        ?? (! $isAvailable
                            ? 'Di luar periode PKL'
                            : ($penempatanAktif === null
                                ? 'Belum ada penempatan disetujui'
                                : ($isWorkday
                                    ? ($date->lt(today())
                                        ? 'Belum check-in'
                                        : ($date->isToday() ? 'Menunggu check-in hari ini' : 'Jadwal kerja mendatang'))
                                    : 'Bukan hari kerja')));

                    $attendanceDays[] = [
                        'day' => $day,
                        'date' => $date->toDateString(),
                        'status' => $record?->status,
                        'status_label' => $statusLabel,
                        'jam_masuk' => $record?->jam_masuk,
                        'is_workday' => $isWorkday,
                        'is_available' => $isAvailable,
                        'is_selected' => $selectedDate?->isSameDay($date) ?? false,
                        'is_today' => $date->isToday(),
                    ];
                }

                while (count($attendanceDays) % 7 !== 0) {
                    $attendanceDays[] = null;
                }

                $checkinCount = $attendance->count();
                $presentCount = $attendance->where('status', 'Hadir')->count();
                $permitCount = $attendance->whereIn('status', ['Izin', 'Sakit'])->count();
                $absentCount = $attendance->where('status', 'Alfa')->count();
                $journalCount = (int) $student->jurnals_count;
                $approvedJournalCount = (int) $student->jurnals_disetujui_count;
                $pendingJournalCount = (int) $student->jurnals_menunggu_count;
                $revisionJournalCount = (int) $student->jurnals_ditolak_count;
                $assessments = $nilaiDirilis
                    ? $this->assessmentsForPlacement($student->penilaians, $penempatanAktif?->dudi_id)
                    : collect();
                $monthNames = [
                    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
                ];
                $todayCheckin = $attendance->first(
                    fn (Absensi $record): bool => $record->tanggal->isToday(),
                );
                $workdaysElapsed = 0;

                if ($penempatanAktif?->periodePkl?->tanggal_mulai?->lte(today())) {
                    $startDate = $penempatanAktif->periodePkl->tanggal_mulai->copy();
                    $endDate = $penempatanAktif->periodePkl->tanggal_selesai->lt(today())
                        ? $penempatanAktif->periodePkl->tanggal_selesai->copy()
                        : today();

                    for ($date = $startDate; $date->lte($endDate); $date->addDay()) {
                        if (in_array($date->dayOfWeekIso, $hariKerja, true)) {
                            $workdaysElapsed++;
                        }
                    }
                }

                return [
                    'profile' => $profile,
                    'student' => $student,
                    'dudi' => $penempatanAktif?->dudi,
                    'teacher' => $student->guru?->user,
                    'teacher_profile' => $student->guru,
                    'attendance_days' => $attendanceDays,
                    'all_attendance' => $attendance,
                    'selected_date' => $selectedDate,
                    'selected_day_attendance' => $selectedDate
                        ? $attendanceByDate->get($selectedDate->toDateString())
                        : null,
                    'selected_date_is_workday' => $selectedDate !== null
                        && $penempatanAktif !== null
                        && in_array($selectedDate->dayOfWeekIso, $hariKerja, true),
                    'selected_date_is_today' => $selectedDate?->isToday() ?? false,
                    'attendance_month_records' => $attendance
                        ->filter(fn (Absensi $record): bool => $record->tanggal->format('Y-m') === $selectedMonth)
                        ->values(),
                    'month_label' => $monthNames[$monthStart->month - 1].' '.$monthStart->year,
                    'checkin_count' => $checkinCount,
                    'present_count' => $presentCount,
                    'permit_count' => $permitCount,
                    'absent_count' => $absentCount,
                    'attendance_rate' => $workdaysElapsed > 0 ? min(100, round(($presentCount / $workdaysElapsed) * 100, 1)) : 0,
                    'workdays_elapsed' => $workdaysElapsed,
                    'penempatan_aktif' => $penempatanAktif,
                    'hari_kerja' => $hariKerja,
                    'last_checkin' => $attendance->sortByDesc('tanggal')->first(),
                    'today_checkin' => $todayCheckin,
                    'teacher_contact_actions' => $this->contactActions($student->guru?->kontak),
                    'dudi_contact_actions' => $this->contactActions($penempatanAktif?->dudi?->kontak),
                    'teacher_can_receive_messages' => $student->guru?->user?->peran === 'guru'
                        && $student->guru->user->aktif,
                    'dudi_can_receive_messages' => $dudiMessagingAvailable
                        && $this->activeDudiUser($penempatanAktif?->dudi) !== null,
                    'journal_count' => $journalCount,
                    'approved_journal_count' => $approvedJournalCount,
                    'pending_journal_count' => $pendingJournalCount,
                    'revision_journal_count' => $revisionJournalCount,
                    'approved_journal_rate' => $journalCount > 0 ? round(($approvedJournalCount / $journalCount) * 100) : 0,
                    'recent_journals' => $student->jurnals,
                    'assessments' => $assessments,
                    'nilai_akhir' => $nilaiDirilis && $periodeAktif
                        ? $finalGradeCalculator->calculate($student, $periodeAktif, $assessments, $penempatanAktif?->dudi_id)
                        : null,
                    'nilai_dirilis' => $nilaiDirilis,
                    'feedback' => $feedbackByStudentId->get($student->id, collect())->take(5)->values(),
                    'mentor' => $penempatanAktif?->dudi?->user,
                ];
            })
            ->values();

        return [
            'anakAnak' => $anakAnak,
            'namaOrangTua' => $request->user()->name,
            'periodeAktif' => $periodeAktif,
            'periodeOptions' => $periodeOptions,
            'selectedMonth' => $selectedMonth,
            'firstAvailableMonth' => $firstAvailableMonth->format('Y-m'),
            'lastAvailableMonth' => $lastAvailableMonth->format('Y-m'),
            'previousMonth' => $previousMonth,
            'nextMonth' => $nextMonth,
        ];
    }

    /**
     * @param  Collection<int, Penilaian>  $assessments
     * @return Collection<int, Penilaian>
     */
    private function assessmentsForPlacement(Collection $assessments, ?int $dudiId): Collection
    {
        return $assessments
            ->filter(fn (Penilaian $assessment): bool => $assessment->penilai !== 'Industri'
                || $assessment->dudi_id === null
                || $dudiId === null
                || (int) $assessment->dudi_id === $dudiId)
            ->values();
    }

    /**
     * @return array{telephone: ?string, whatsapp: ?string}
     */
    private function contactActions(?string $contact): array
    {
        $telephone = preg_replace('/[^\d+]/', '', $contact ?? '');
        $digits = preg_replace('/\D/', '', $contact ?? '');
        $whatsAppDigits = $digits;

        if (str_starts_with($whatsAppDigits, '0')) {
            $whatsAppDigits = '62'.substr($whatsAppDigits, 1);
        }

        return [
            'telephone' => $digits !== '' ? 'tel:'.$telephone : null,
            'whatsapp' => strlen($whatsAppDigits) >= 8 && str_starts_with($whatsAppDigits, '62')
                ? 'https://wa.me/'.$whatsAppDigits
                : null,
        ];
    }

    private function activeDudiUser(?Dudi $dudi): ?User
    {
        if ($dudi === null) {
            return null;
        }

        $recipient = $dudi->users->first(
            fn (User $user): bool => $user->peran === 'pembimbing_dudi' && $user->aktif,
        ) ?? $dudi->user;

        return $recipient?->peran === 'pembimbing_dudi' && $recipient->aktif ? $recipient : null;
    }

    /**
     * 1. Dashboard Ringkasan Orang Tua
     */
    public function index(Request $request): View
    {
        $data = $this->getParentChildrenData($request);

        return view('orangtua.dashboard', $data);
    }

    public function show(Request $request, Siswa $siswa): View
    {
        $data = $this->getParentChildrenData($request);
        $anak = $data['anakAnak']->first(
            fn (array $child): bool => $child['student']->getKey() === $siswa->getKey(),
        );

        abort_if($anak === null, 404);

        return view('orangtua.anak', [
            ...$data,
            'anak' => $anak,
        ]);
    }

    /**
     * 2. Presensi & Kehadiran Ananda
     */
    public function kehadiran(Request $request): View
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'siswa_id' => ['nullable', 'integer'],
        ]);
        $data = $this->getParentChildrenData(
            $request,
            $filters['bulan'] ?? null,
            $filters['tanggal'] ?? null,
        );
        $childOptions = $data['anakAnak']
            ->map(fn (array $child): array => [
                'id' => (int) $child['student']->id,
                'nama' => $child['student']->nama,
            ])
            ->values();
        $selectedChildId = isset($filters['siswa_id']) ? (int) $filters['siswa_id'] : null;

        if ($selectedChildId !== null) {
            abort_unless($childOptions->contains(fn (array $child): bool => $child['id'] === $selectedChildId), 404);
            $data['anakAnak'] = $data['anakAnak']
                ->filter(fn (array $child): bool => (int) $child['student']->id === $selectedChildId)
                ->values();
        }

        return view('orangtua.kehadiran', [
            ...$data,
            'childOptions' => $childOptions,
            'selectedChildId' => $selectedChildId,
        ]);
    }

    /**
     * 3. Jurnal & Logbook Aktivitas Magang
     */
    public function logbook(Request $request): View
    {
        $data = $this->getParentChildrenData($request);

        return view('orangtua.logbook', $data);
    }

    /**
     * 4. Evaluasi Nilai & Capaian PKL
     */
    public function penilaian(Request $request): View
    {
        $data = $this->getParentChildrenData($request);

        return view('orangtua.penilaian', $data);
    }

    /**
     * 5. Informasi Mitra & Pembimbing
     */
    public function mitra(Request $request): View
    {
        $data = $this->getParentChildrenData($request);

        return view('orangtua.mitra', $data);
    }

    /**
     * 6. Pengaturan Akun Wali Murid
     */
    public function pengaturan(Request $request): View
    {
        $data = $this->getParentChildrenData($request);

        return view('orangtua.pengaturan', $data);
    }

    /**
     * Update Password Akun Wali (Sesuai PRD A3)
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui dengan aman.');
    }
}

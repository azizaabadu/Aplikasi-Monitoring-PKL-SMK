<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\DudiFeedback;
use App\Models\OrangTua;
use App\Models\PeriodePkl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Helper to load student data associated with this parent.
     */
    protected function getParentChildrenData(Request $request): array
    {
        $user = $request->user();
        if (! $user) {
            return [
                'anakAnak' => collect(),
                'namaOrangTua' => 'Wali Murid',
                'periodeAktif' => null,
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
        $monthStart = $referenceDate->copy()->startOfMonth();
        $monthEnd = $referenceDate->copy()->endOfMonth();
        $activityStart = $periodeAktif?->tanggal_mulai ?? $monthStart;
        $activityEnd = $periodeAktif?->tanggal_selesai ?? $monthEnd;
        $periodeId = $periodeAktif?->id ?? 0;

        $profiles = $user
            ->orangTua()
            ->with([
                'siswa' => function (BelongsTo $relation) use ($activityStart, $activityEnd, $periodeId): void {
                    $relation->getQuery()
                        ->with([
                            'user:id,name',
                            'guru:id,user_id,nama,kontak,nip',
                            'guru.user:id,name',
                            'penempatans.dudi:id,user_id,nama_dudi,bidang_usaha,alamat,kontak,pimpinan',
                            'penempatans.dudi.user:id,name',
                            'penempatans.periodePkl',
                            'penilaians' => fn (Relation $assessmentQuery) => $assessmentQuery
                                ->where('periode_pkl_id', $periodeId),
                            'absensis' => fn ($attendanceQuery) => $attendanceQuery
                                ->whereBetween('tanggal', [$activityStart->toDateString(), $activityEnd->toDateString()])
                                ->orderByDesc('tanggal'),
                            'jurnals' => fn ($journalQuery) => $journalQuery
                                ->where('status', 'Disetujui')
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
        $nilaiDirilis = $periodeAktif?->status === 'selesai';

        $anakAnak = $profiles
            ->map(function (OrangTua $profile) use ($monthStart, $periodeAktif, $nilaiDirilis, $feedbackByStudentId): array {
                $student = $profile->siswa;
                $attendance = $student->absensis;
                $attendanceByDate = $attendance->keyBy(
                    fn (Absensi $record): string => Carbon::parse($record->tanggal)->toDateString(),
                );
                $attendanceDays = array_fill(0, $monthStart->dayOfWeekIso - 1, null);

                for ($day = 1; $day <= $monthStart->daysInMonth; $day++) {
                    $date = $monthStart->copy()->day($day);
                    $record = $attendanceByDate->get($date->toDateString());

                    $attendanceDays[] = [
                        'day' => $day,
                        'date' => $date->toDateString(),
                        'status' => $record?->status,
                        'jam_masuk' => $record?->jam_masuk,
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
                $monthNames = [
                    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
                ];
                $todayCheckin = $attendance->first(
                    fn (Absensi $record): bool => $record->tanggal->isToday(),
                );
                $penempatanAktif = $student->penempatans
                    ->first(fn ($penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periode_pkl_id === $periodeAktif?->id);
                $hariKerja = $penempatanAktif?->hari_kerja ?? [1, 2, 3, 4, 5];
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
                $activities = $attendance
                    ->map(fn (Absensi $record): array => [
                        'sort_at' => $record->tanggal.' '.($record->jam_masuk ?: '00:00:00'),
                        'title' => 'Presensi '.$record->status,
                        'description' => 'Presensi harian tercatat di sistem.',
                        'date' => Carbon::parse($record->tanggal)->format('d/m/Y'),
                        'time' => $record->jam_masuk,
                        'kind' => 'attendance',
                    ])
                    ->concat($student->jurnals->map(fn ($journal): array => [
                        'sort_at' => $journal->created_at?->toDateTimeString() ?? $journal->tanggal,
                        'title' => 'Logbook disahkan',
                        'description' => $journal->kegiatan,
                        'date' => Carbon::parse($journal->tanggal)->format('d/m/Y'),
                        'time' => $journal->created_at?->format('H:i'),
                        'kind' => 'journal',
                    ]))
                    ->sortByDesc('sort_at')
                    ->take(6)
                    ->values();

                return [
                    'profile' => $profile,
                    'student' => $student,
                    'dudi' => $penempatanAktif?->dudi,
                    'teacher' => $student->guru?->user,
                    'teacher_profile' => $student->guru,
                    'attendance_days' => $attendanceDays,
                    'all_attendance' => $attendance,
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
                    'journal_count' => $journalCount,
                    'approved_journal_count' => $approvedJournalCount,
                    'pending_journal_count' => $pendingJournalCount,
                    'approved_journal_rate' => $journalCount > 0 ? round(($approvedJournalCount / $journalCount) * 100) : 0,
                    'recent_journals' => $student->jurnals,
                    'assessments' => $nilaiDirilis ? $student->penilaians : collect(),
                    'nilai_dirilis' => $nilaiDirilis,
                    'feedback' => $feedbackByStudentId->get($student->id, collect())->take(5)->values(),
                    'activities' => $activities,
                    'mentor' => $penempatanAktif?->dudi?->user,
                ];
            })
            ->values();

        return [
            'anakAnak' => $anakAnak,
            'namaOrangTua' => $request->user()->name,
            'periodeAktif' => $periodeAktif,
            'periodeOptions' => $periodeOptions,
        ];
    }

    /**
     * 1. Dashboard Ringkasan Orang Tua
     */
    public function index(Request $request): View
    {
        $data = $this->getParentChildrenData($request);

        return view('orangtua.dashboard', $data);
    }

    /**
     * 2. Presensi & Kehadiran Ananda
     */
    public function kehadiran(Request $request): View
    {
        $data = $this->getParentChildrenData($request);

        return view('orangtua.kehadiran', $data);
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

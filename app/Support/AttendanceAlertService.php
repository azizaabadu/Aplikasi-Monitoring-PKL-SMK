<?php

namespace App\Support;

use App\Models\AbsensiPeringatan;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class AttendanceAlertService
{
    public function evaluate(): int
    {
        $createdCount = 0;

        $this->activePlacements()->chunkById(100, function (EloquentCollection $placements) use (&$createdCount): void {
            $createdCount += $this->evaluatePlacements($placements);
        });

        return $createdCount;
    }

    public function evaluateForUser(User $user): int
    {
        $studentIds = match ($user->peran) {
            'siswa' => Siswa::query()->where('user_id', $user->id)->pluck('id'),
            'orang_tua' => OrangTua::query()->where('user_id', $user->id)->pluck('siswa_id'),
            'guru' => Siswa::query()
                ->where('guru_id', Guru::query()->where('user_id', $user->id)->value('id') ?? 0)
                ->pluck('id'),
            default => collect(),
        };

        if ($studentIds->isEmpty()) {
            return 0;
        }

        return $this->evaluatePlacements(
            $this->activePlacements()->whereIn('siswa_id', $studentIds)->get()
        );
    }

    public function warningsFor(User $user): Collection
    {
        return AbsensiPeringatan::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', today())
            ->with([
                'siswa:id,nama',
                'siswa.absensis' => fn (HasMany $query) => $query->whereDate('tanggal', today()),
                'penempatan:id,jam_masuk',
            ])
            ->latest()
            ->get()
            ->filter(fn (AbsensiPeringatan $warning): bool => $this->isStillRelevant($warning))
            ->values();
    }

    private function activePlacements(): Builder
    {
        return Penempatan::query()
            ->where('status', 'disetujui')
            ->whereNotNull('jam_masuk')
            ->whereNotNull('jam_pulang')
            ->whereHas('periodePkl', fn (Builder $query) => $query
                ->where('status', 'berjalan')
                ->whereDate('tanggal_mulai', '<=', today())
                ->whereDate('tanggal_selesai', '>=', today()))
            ->with([
                'siswa.user',
                'siswa.guru.user',
                'siswa.orangTua.user',
                'siswa.absensis' => fn (HasMany $query) => $query->whereDate('tanggal', today()),
            ]);
    }

    private function evaluatePlacements(EloquentCollection $placements): int
    {
        $createdCount = 0;
        $now = now();

        foreach ($placements as $placement) {
            $student = $placement->siswa;

            if ($student === null || ! in_array((int) $now->dayOfWeekIso, array_map('intval', $placement->hari_kerja ?? []), true)) {
                continue;
            }

            $attendance = $student->absensis->first();
            if ($attendance !== null && in_array($attendance->status, ['Izin', 'Sakit'], true)) {
                continue;
            }

            $clockIn = today()->setTimeFromTimeString((string) $placement->jam_masuk);
            $clockOut = today()->setTimeFromTimeString((string) $placement->jam_pulang);
            $absenceDeadline = $clockOut->copy()->addHours(2);
            $eightPm = today()->setTime(20, 0);

            if ($absenceDeadline->lt($eightPm)) {
                $absenceDeadline = $eightPm;
            }

            if ($attendance === null || $attendance->jam_masuk === null) {
                if ($now->greaterThanOrEqualTo($absenceDeadline)) {
                    $createdCount += $this->createWarnings($placement, 'tanpa_keterangan', 'urgent');
                } elseif ($now->greaterThanOrEqualTo($clockIn->copy()->addMinutes(15))) {
                    $createdCount += $this->createWarnings($placement, 'belum_absen_masuk', 'warning');
                }

                continue;
            }

            if ($attendance->status === 'Hadir'
                && today()->setTimeFromTimeString((string) $attendance->jam_masuk)->greaterThan($clockIn)) {
                $createdCount += $this->createWarnings($placement, 'terlambat', 'warning');
            }

            if ($attendance->status === 'Hadir' && $attendance->jam_pulang === null
                && $now->greaterThanOrEqualTo($clockOut->copy()->addMinutes(30))) {
                $createdCount += $this->createWarnings($placement, 'belum_absen_pulang', 'warning');
            }
        }

        return $createdCount;
    }

    private function createWarnings(Penempatan $placement, string $jenis, string $tingkat): int
    {
        $student = $placement->siswa;
        if ($student === null) {
            return 0;
        }

        $recipients = collect([
            $student->user,
            ...$student->orangTua->pluck('user')->all(),
            $student->guru?->user,
        ])->filter()->unique('id');

        $titles = [
            'belum_absen_masuk' => 'Belum absen masuk',
            'belum_absen_pulang' => 'Belum absen pulang',
            'tanpa_keterangan' => 'Tidak ada presensi tanpa keterangan',
            'terlambat' => 'Terlambat masuk',
        ];
        $createdCount = 0;
        $attendance = $student->absensis->first();
        $actualCheckin = $attendance?->jam_masuk === null
            ? null
            : substr((string) $attendance->jam_masuk, 0, 5);
        $scheduledCheckin = substr((string) $placement->jam_masuk, 0, 5);

        foreach ($recipients as $recipient) {
            $name = $student->nama;
            $message = match ($recipient->peran) {
                'siswa' => match ($jenis) {
                    'belum_absen_masuk' => 'Anda belum melakukan absen masuk, padahal jadwal kerja sudah dimulai.',
                    'belum_absen_pulang' => 'Anda belum melakukan absen pulang setelah jadwal kerja berakhir.',
                    'terlambat' => "Anda terlambat masuk. Jadwal mulai pukul {$scheduledCheckin}, sedangkan Anda absen pukul {$actualCheckin}.",
                    default => 'Anda belum mengirim presensi hari ini. Segera hubungi pembimbing dan berikan keterangan.',
                },
                'orang_tua' => match ($jenis) {
                    'belum_absen_masuk' => "Anak Anda, {$name}, belum melakukan absen masuk setelah jadwal kerja dimulai.",
                    'belum_absen_pulang' => "Anak Anda, {$name}, belum melakukan absen pulang setelah jadwal kerja berakhir.",
                    'terlambat' => "Anak Anda, {$name}, terlambat masuk. Jadwal pukul {$scheduledCheckin}, absen tercatat pukul {$actualCheckin}.",
                    default => "Anak Anda, {$name}, tidak memiliki presensi hari ini tanpa keterangan.",
                },
                default => match ($jenis) {
                    'belum_absen_masuk' => "Siswa bimbingan {$name} belum melakukan absen masuk setelah jadwal kerja dimulai.",
                    'belum_absen_pulang' => "Siswa bimbingan {$name} belum melakukan absen pulang setelah jadwal kerja berakhir.",
                    'terlambat' => "Siswa bimbingan {$name} terlambat masuk. Jadwal pukul {$scheduledCheckin}, absen tercatat pukul {$actualCheckin}.",
                    default => "Siswa bimbingan {$name} tidak memiliki presensi hari ini tanpa keterangan.",
                },
            };

            $warning = AbsensiPeringatan::query()->firstOrCreate(
                [
                    'user_id' => $recipient->id,
                    'siswa_id' => $student->id,
                    'tanggal' => today(),
                    'jenis' => $jenis,
                ],
                [
                    'penempatan_id' => $placement->id,
                    'tingkat' => $tingkat,
                    'judul' => $titles[$jenis],
                    'pesan' => $message,
                ]
            );

            if ($warning->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        return $createdCount;
    }

    private function isStillRelevant(AbsensiPeringatan $warning): bool
    {
        $attendance = $warning->siswa?->absensis->first();

        return match ($warning->jenis) {
            'belum_absen_masuk' => $attendance === null
                || ($attendance->jam_masuk === null && ! in_array($attendance->status, ['Izin', 'Sakit'], true)),
            'belum_absen_pulang' => $attendance !== null
                && $attendance->status === 'Hadir'
                && $attendance->jam_masuk !== null
                && $attendance->jam_pulang === null,
            'terlambat' => $attendance !== null
                && $attendance->status === 'Hadir'
                && $attendance->jam_masuk !== null
                && $warning->penempatan?->jam_masuk !== null
                && today()->setTimeFromTimeString((string) $attendance->jam_masuk)
                    ->greaterThan(today()->setTimeFromTimeString((string) $warning->penempatan->jam_masuk)),
            'tanpa_keterangan' => $attendance === null,
            default => false,
        };
    }
}

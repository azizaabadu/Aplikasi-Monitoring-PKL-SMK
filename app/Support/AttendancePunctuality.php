<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\Penempatan;
use Illuminate\Support\Collection;

class AttendancePunctuality
{
    public static function statusFor(Absensi $attendance, Collection $placements): string
    {
        if ($attendance->status !== 'Hadir') {
            return 'not_applicable';
        }

        if ($attendance->jam_masuk === null) {
            return 'missing_time';
        }

        $placement = $placements
            ->filter(fn (Penempatan $placement): bool => $placement->status === 'disetujui'
                && $placement->periodePkl?->tanggal_mulai?->lte($attendance->tanggal)
                && $placement->periodePkl?->tanggal_selesai?->gte($attendance->tanggal))
            ->sortByDesc(fn (Penempatan $placement): int => $placement->periodePkl?->tanggal_mulai?->timestamp ?? 0)
            ->first();

        if ($placement === null || $placement->jam_masuk === null) {
            return 'missing_schedule';
        }

        if (! in_array(
            $attendance->tanggal->dayOfWeekIso,
            array_map('intval', $placement->hari_kerja ?? []),
            true
        )) {
            return 'off_schedule';
        }

        $actualCheckin = $attendance->tanggal->copy()->setTimeFromTimeString((string) $attendance->jam_masuk);
        $scheduledCheckin = $attendance->tanggal->copy()->setTimeFromTimeString((string) $placement->jam_masuk);

        return $actualCheckin->greaterThan($scheduledCheckin) ? 'late' : 'on_time';
    }
}

<?php

namespace App\Console\Commands;

use App\Support\AttendanceAlertService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:check-attendance-alerts')]
#[Description('Evaluate active PKL attendance schedules and create alerts')]
class CheckAttendanceAlerts extends Command
{
    public function handle(AttendanceAlertService $attendanceAlertService): int
    {
        $createdCount = $attendanceAlertService->evaluate();
        $this->info("Created {$createdCount} attendance alert(s).");

        return self::SUCCESS;
    }
}

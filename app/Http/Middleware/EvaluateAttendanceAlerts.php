<?php

namespace App\Http\Middleware;

use App\Support\AttendanceAlertService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EvaluateAttendanceAlerts
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null) {
            $attendanceAlertService = app(AttendanceAlertService::class);
            $attendanceAlertService->evaluateForUser($user);
        }

        return $next($request);
    }
}

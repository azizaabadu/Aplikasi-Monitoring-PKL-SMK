<?php

namespace App\Http\Middleware;

use App\Models\PeriodePkl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentAcademicYear
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $activePeriod = PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan', 'persiapan', 'penilaian'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 WHEN status = 'pengajuan' THEN 1 WHEN status = 'persiapan' THEN 2 ELSE 3 END")
            ->latest('tanggal_mulai')
            ->first();

        if ($activePeriod !== null) {
            config(['app.academic_year' => $activePeriod->tahun_ajaran]);
        }

        return $next($request);
    }
}

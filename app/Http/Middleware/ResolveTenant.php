<?php

namespace App\Http\Middleware;

use App\Models\Sekolah;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantContext = app(TenantContext::class);
        $tenantContext->setSekolahId(null);
        $user = $request->user();

        if ($user !== null && $user->peran === 'pembimbing_dudi') {
            $tenantContext->setSekolahId(null);

            return $next($request);
        }

        if ($user === null || $user->sekolah_id === null) {
            return $this->reject($request, 'Akun ini belum terhubung ke sekolah. Hubungi administrator.');
        }

        $school = Sekolah::query()->find($user->sekolah_id);

        if ($school === null || ! $school->aktif) {
            return $this->reject($request, 'Sekolah akun ini tidak aktif. Hubungi administrator.');
        }

        $tenantContext->setSekolahId((int) $school->id);

        return $next($request);
    }

    private function reject(Request $request, string $message): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', $message);
    }
}

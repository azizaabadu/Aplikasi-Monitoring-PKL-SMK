<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (isset($user->aktif) && !$user->aktif) {
            abort(403, 'Akun Anda berstatus nonaktif.');
        }

        if (empty($roles)) {
            return $next($request);
        }

        $userPeran = strtolower(trim((string) ($user->peran ?? $user->role ?? '')));
        $allowed = array_map(fn (string $r): string => strtolower(trim($r)), $roles);

        if ($userPeran !== '' && in_array($userPeran, $allowed, true)) {
            return $next($request);
        }

        abort(
            403,
            "Akses ditolak (403). Anda sedang login sebagai '{$user->username}' dengan peran '{$userPeran}', sedangkan halaman ini khusus untuk peran: " . implode(', ', $allowed) . '.'
        );
    }
}

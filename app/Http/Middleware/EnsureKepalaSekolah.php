<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKepalaSekolah
{
    /**
     * Memastikan hanya pengguna aktif dengan peran kepala_sekolah yang dapat mengakses route.
     * Sesuai PRD Bagian 3 & Bagian 9: pembatasan hak akses wajib dilakukan di server.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (isset($user->aktif) && ! $user->aktif) {
            abort(403, 'Akun Anda berstatus nonaktif.');
        }

        // Mendukung kolom 'peran' (sesuai PRD) maupun 'role' jika berbeda penamaan
        $role = $user->peran ?? $user->role ?? null;

        if ($role !== 'kepala_sekolah') {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Kepala Sekolah.');
        }

        return $next($request);
    }
}

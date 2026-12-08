<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const INVALID_CREDENTIALS = 'Role, username, atau password salah';

    public function create(): View
    {
        return view('auth.login', [
            'roles' => User::ROLES,
            'canRegisterAdmin' => config('auth.admin_registration_code') !== null
                && config('auth.admin_registration_code') !== ''
                && ! User::query()->where('peran', 'admin')->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'peran' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withInput($request->only('peran', 'username'))
                ->with('error', self::INVALID_CREDENTIALS);
        }

        $credentials = $validator->validated();

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'peran' => $credentials['peran'],
            'aktif' => true,
        ])) {
            return back()
                ->withInput($request->only('peran', 'username'))
                ->with('error', self::INVALID_CREDENTIALS);
        }

        $user = $request->user();

        if ($user->peran !== 'pembimbing_dudi' && ($user->sekolah_id === null || ! Sekolah::query()
            ->whereKey($user->sekolah_id)
            ->where('aktif', true)
            ->exists())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('peran', 'username'))
                ->with('error', self::INVALID_CREDENTIALS);
        }

        $request->session()->regenerate();

        return redirect()->route(match ($request->user()->peran) {
            'admin' => 'admin.dashboard',
            'siswa' => 'siswa.dashboard',
            'orang_tua' => 'orangtua.dashboard',
            'guru' => 'guru.dashboard',
            'pembimbing_dudi' => 'dudi.dashboard',
            'kepala_sekolah' => 'kepsek.dashboard',
        });
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $this->rejectNonAdminRole($request);

        if ($request->user() !== null) {
            abort_unless($request->user()->peran === 'admin', 403);

            return redirect()->route('admin.dashboard');
        }

        if (! $this->registrationIsAvailable()) {
            return redirect()->route('login')->with('status', 'Registrasi admin pertama sudah ditutup.');
        }

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->rejectNonAdminRole($request);
        abort_if($request->user() !== null && $request->user()->peran !== 'admin', 403);
        abort_unless($this->registrationIsAvailable(), 403, 'Registrasi admin pertama sudah ditutup.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'registration_code' => ['required', 'string', 'max:255'],
        ]);

        $registrationCode = (string) config('auth.admin_registration_code');

        if (! hash_equals($registrationCode, $data['registration_code'])) {
            return back()
                ->withInput($request->only('name', 'username'))
                ->withErrors(['registration_code' => 'Kode registrasi tidak cocok.']);
        }

        User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => null,
            'password' => Hash::make($data['password']),
            'peran' => 'admin',
            'aktif' => true,
        ]);

        return redirect()->route('login')->with('status', 'Akun admin berhasil dibuat. Silakan masuk.');
    }

    private function rejectNonAdminRole(Request $request): void
    {
        $requestedRole = $request->input('peran', $request->input('role', $request->query('peran', $request->query('role'))));

        abort_if($requestedRole !== null && $requestedRole !== 'admin', 403);
    }

    private function registrationIsAvailable(): bool
    {
        return filled(config('auth.admin_registration_code'))
            && ! User::query()->where('peran', 'admin')->exists();
    }
}

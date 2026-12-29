<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

        if (!$this->registrationIsEnabled()) {
            return redirect()->route('login')->with('status', 'Pendaftaran sekolah belum dibuka.');
        }

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->rejectNonAdminRole($request);
        abort_if($request->user() !== null && $request->user()->peran !== 'admin', 403);
        abort_unless($this->registrationIsEnabled(), 403, 'Pendaftaran sekolah belum dibuka.');

        $data = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:255'],
            'npsn' => ['required', 'string', 'digits:8', Rule::unique('sekolahs', 'npsn')],
            'alamat' => ['nullable', 'string', 'max:2000'],
            'kabupaten_kota' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'registration_code' => ['required', 'string', 'max:255'],
        ]);

        $registrationCode = (string) config('auth.admin_registration_code', '');
        $username = Str::lower(trim($data['username']));

        if ($registrationCode === '' || !hash_equals($registrationCode, $data['registration_code'])) {

        if ($registrationCode === '' || ! hash_equals($registrationCode, $data['registration_code'])) {
            return back()
                ->withInput($request->except('password', 'password_confirmation', 'registration_code'))
                ->withErrors(['registration_code' => 'Kode registrasi tidak cocok.']);
        }

        DB::transaction(function () use ($data, $username): void {
            $school = Sekolah::query()->create([
                'nama_sekolah' => $data['nama_sekolah'],
                'npsn' => $data['npsn'],
                'alamat' => $data['alamat'] ?? null,
                'kabupaten_kota' => $data['kabupaten_kota'] ?? null,
                'telepon' => $data['telepon'] ?? null,
                'aktif' => true,
            ]);

            User::query()->create([
                'name' => $data['name'],
                'username' => $username,
                'email' => null,
                'password' => Hash::make($data['password']),
                'peran' => 'admin',
                'aktif' => true,
                'sekolah_id' => $school->id,
            ]);
        });

        return redirect()->route('login')->with('status', 'Sekolah dan akun admin berhasil dibuat. Silakan masuk.');
    }

    private function rejectNonAdminRole(Request $request): void
    {
        $roles = [$request->user()?->peran, $request->input('role'), $request->input('peran')];

        foreach ($roles as $role) {
            abort_if($role !== null && $role !== 'admin', 403);
        }
    }

    private function registrationIsEnabled(): bool
    {
        return filled(config('auth.admin_registration_code'));
    }
}

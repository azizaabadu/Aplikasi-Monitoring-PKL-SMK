<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        // Admin sengaja tidak diizinkan mendaftar lewat halaman registrasi publik
        $validated = $request->validate([
            'peran' => ['required', 'string', Rule::in(['siswa', 'orang_tua', 'guru', 'pembimbing_dudi', 'kepala_sekolah'])],
            'username' => ['required', 'string', 'min:4', 'max:100', 'alpha_dash', 'unique:users,username'],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],

            // Khusus siswa
            'nisn' => [
                'required_if:peran,siswa',
                'nullable',
                'string',
                'min:6',
                'max:20',
                Rule::unique('siswas', 'nis')->whereNotNull('user_id'),
            ],
            'jurusan' => ['required_if:peran,siswa', 'nullable', 'string', 'max:100'],
            'kelas' => ['required_if:peran,siswa', 'nullable', 'string', 'max:100'],

            // Khusus orang tua
            'nisn_anak' => ['nullable', 'string', 'max:20'],

            // Khusus guru & kepala sekolah
            'nip' => ['required_if:peran,guru,kepala_sekolah', 'nullable', 'string', 'max:30'],

            // Khusus pembimbing DUDI
            'nama_dudi' => ['required_if:peran,pembimbing_dudi', 'nullable', 'string', 'max:255'],
        ]);

        $peran = $validated['peran'];
        $username = Str::lower(trim($validated['username']));

        $kontak = null;
        if (! empty($validated['no_wa'])) {
            $digits = preg_replace('/\D+/', '', $validated['no_wa']);
            if ($digits !== '') {
                $kontak = str_starts_with($digits, '62') ? '+'.$digits : '+62'.$digits;
            }
        }

        $user = DB::transaction(function () use ($validated, $peran, $username, $kontak): User {
            $newUser = User::create([
                'name' => $validated['nama'],
                'username' => $username,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'peran' => $peran,
                'aktif' => true,
            ]);

            if ($peran === 'siswa') {
                $importedStudent = Siswa::query()
                    ->where('nis', $validated['nisn'])
                    ->lockForUpdate()
                    ->first();

                if ($importedStudent !== null) {
                    $identityMatches = Str::lower(trim($importedStudent->nama)) === Str::lower(trim($validated['nama']))
                        && Str::lower(trim($importedStudent->kelas)) === Str::lower(trim($validated['kelas']))
                        && Str::lower(trim($importedStudent->jurusan)) === Str::lower(trim($validated['jurusan']));

                    if ($importedStudent->user_id !== null || ! $identityMatches) {
                        throw ValidationException::withMessages([
                            'nisn' => 'Data NIS tidak cocok dengan data siswa yang diimpor. Periksa NIS, nama, kelas, dan jurusan kepada sekolah.',
                        ]);
                    }

                    $importedStudent->update([
                        'user_id' => $newUser->id,
                        'kontak' => $kontak ?? $importedStudent->kontak,
                    ]);
                } else {
                    Siswa::create([
                        'user_id' => $newUser->id,
                        'nis' => $validated['nisn'],
                        'nama' => $validated['nama'],
                        'kelas' => $validated['kelas'],
                        'jurusan' => $validated['jurusan'],
                        'kontak' => $kontak,
                    ]);
                }
            } elseif ($peran === 'orang_tua') {
                $siswaAnak = ! empty($validated['nisn_anak'])
                    ? Siswa::where('nis', $validated['nisn_anak'])->first()
                    : null;

                OrangTua::create([
                    'user_id' => $newUser->id,
                    'siswa_id' => $siswaAnak?->id,
                    'nama_wali' => $validated['nama'],
                    'kontak' => $kontak,
                    'alamat' => $validated['alamat'] ?? null,
                ]);
            } elseif ($peran === 'guru') {
                Guru::create([
                    'user_id' => $newUser->id,
                    'nip' => $validated['nip'],
                    'nama' => $validated['nama'],
                    'kontak' => $kontak,
                ]);
            } elseif ($peran === 'pembimbing_dudi') {
                Dudi::create([
                    'user_id' => $newUser->id,
                    'nama_dudi' => $validated['nama_dudi'],
                    'alamat' => $validated['alamat'] ?? '-',
                    'pimpinan' => $validated['nama'],
                    'kontak' => $kontak,
                    'aktif' => true,
                ]);
            }

            return $newUser;
        });

        event(new Registered($user));

        return redirect()
            ->route('login')
            ->withInput(['username' => $user->username, 'peran' => $user->peran])
            ->with('status', "Akun {$user->username} berhasil dibuat. Silakan login untuk melanjutkan.");
    }
}

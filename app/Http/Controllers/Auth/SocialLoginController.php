<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialLoginController extends Controller
{
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $peran = strtolower(trim((string) $request->query('peran', 'siswa')));
        if ($peran === 'dudi') {
            $peran = 'pembimbing_dudi';
        } elseif ($peran === 'ortu') {
            $peran = 'orang_tua';
        } elseif ($peran === 'kepsek') {
            $peran = 'kepala_sekolah';
        }

        if (! in_array($peran, ['siswa', 'orang_tua', 'guru', 'pembimbing_dudi', 'kepala_sekolah', 'admin'], true)) {
            $peran = 'siswa';
        }

        $request->session()->put('oauth_peran', $peran);

        $driver = Socialite::driver('google')
            ->redirectUrl(config("services.{$provider}.redirect"));

        if ($provider === 'belajarid') {
            // Hint domain belajar.id pada layar pemilihan akun Google
            $driver->with(['hd' => 'belajar.id']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        try {
            $socialUser = Socialite::driver('google')
                ->redirectUrl(config("services.{$provider}.redirect"))
                ->user();
        } catch (Throwable $e) {
            return redirect()
                ->route('login')
                ->with('error', 'Gagal terhubung ke layanan '.$provider.'. Pastikan URI redirect di Google Cloud Console sudah sesuai.');
        }

        $email = strtolower(trim((string) $socialUser->getEmail()));
        if ($email === '') {
            return redirect()
                ->route('login')
                ->with('error', 'Akun tidak mengembalikan alamat email yang valid.');
        }

        // Validasi khusus Belajar.id (opsional: pastikan domain berakhiran .belajar.id)
        if ($provider === 'belajarid' && ! str_ends_with($email, '.belajar.id') && ! str_ends_with($email, '@belajar.id')) {
            return redirect()
                ->route('login')
                ->with('error', 'Gunakan akun resmi berdomain belajar.id untuk masuk melalui tombol Belajar.id.');
        }

        $peranSession = (string) $request->session()->pull('oauth_peran', 'siswa');

        // 1. Cek apakah email sudah ada di database
        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            if (! $existingUser->aktif) {
                return redirect()
                    ->route('login')
                    ->with('error', 'Akun Anda belum aktif. Silakan hubungi Admin PKL.');
            }

            Auth::login($existingUser, true);
            $request->session()->regenerate();

            return redirect()->route('dashboard');
        }

        // 2. Jika email belum terdaftar: blokir pendaftaran otomatis untuk peran admin
        if ($peranSession === 'admin') {
            return redirect()
                ->route('login')
                ->with('error', 'Akun Admin tidak dapat dibuat melalui login Google/Belajar.id.');
        }

        $nama = trim((string) ($socialUser->getName() ?: Str::before($email, '@')));
        $baseUsername = Str::slug(Str::before($email, '@'), '_');
        $username = $baseUsername !== '' ? $baseUsername : $peranSession.'_'.Str::lower(Str::random(6));
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername.'_'.random_int(10, 999);
        }

        $newUser = DB::transaction(function () use ($nama, $username, $email, $peranSession): User {
            $createdUser = User::create([
                'name' => $nama,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'peran' => $peranSession,
                'aktif' => true,
            ]);

            if ($peranSession === 'siswa') {
                Siswa::create([
                    'user_id' => $createdUser->id,
                    'nis' => 'OAUTH-'.$createdUser->id,
                    'nama' => $nama,
                    'kelas' => '-',
                    'jurusan' => '-',
                ]);
            } elseif ($peranSession === 'orang_tua') {
                OrangTua::create([
                    'user_id' => $createdUser->id,
                    'nama_wali' => $nama,
                ]);
            } elseif ($peranSession === 'guru') {
                Guru::create([
                    'user_id' => $createdUser->id,
                    'nip' => 'OAUTH-'.$createdUser->id,
                    'nama' => $nama,
                ]);
            } elseif ($peranSession === 'pembimbing_dudi') {
                Dudi::create([
                    'user_id' => $createdUser->id,
                    'nama_dudi' => 'Instansi '.$nama,
                    'alamat' => '-',
                    'pimpinan' => $nama,
                    'aktif' => true,
                ]);
            }

            return $createdUser;
        });

        Auth::login($newUser, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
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
use Laravel\Socialite\Two\GoogleProvider;
use Throwable;

class SocialLoginController extends Controller
{
    /**
     * @return array<int, string>
     */
    private function allowedProviders(): array
    {
        return ['google', 'belajarid'];
    }

    private function normalizeRole(?string $rawRole): string
    {
        $peran = strtolower(trim((string) $rawRole));

        $peran = match ($peran) {
            'dudi' => 'pembimbing_dudi',
            'ortu', 'wali' => 'orang_tua',
            'kepsek' => 'kepala_sekolah',
            default => $peran,
        };

        $validRoles = ['siswa', 'orang_tua', 'guru', 'pembimbing_dudi', 'kepala_sekolah', 'admin'];

        return in_array($peran, $validRoles, true) ? $peran : 'siswa';
    }

    private function resolveRedirectUrl(string $provider): string
    {
        $configured = config("services.{$provider}.redirect");
        if (! empty($configured)) {
            return (string) $configured;
        }

        return rtrim((string) config('app.url'), '/')."/auth/{$provider}/callback";
    }

    private function buildProviderDriver(Request $request, string $provider): GoogleProvider
    {
        $serviceConfig = config("services.{$provider}", []);
        $googleConfig = config('services.google', []);

        $clientId = $serviceConfig['client_id'] ?? $googleConfig['client_id'] ?? '';
        $clientSecret = $serviceConfig['client_secret'] ?? $googleConfig['client_secret'] ?? '';
        $redirectUrl = $this->resolveRedirectUrl($provider);

        $httpClient = app()->environment('local')
            ? ['verify' => false]
            : [];

        $driver = Socialite::buildProvider(GoogleProvider::class, [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect' => $redirectUrl,
            'guzzle' => $httpClient,
        ]);

        $params = ['prompt' => 'select_account'];
        if ($provider === 'belajarid') {
            $params['hd'] = 'belajar.id';
        }

        return $driver->with($params);
    }

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $provider = strtolower(trim($provider));
        if (! in_array($provider, $this->allowedProviders(), true)) {
            return redirect()
                ->route('login')
                ->with('error', 'Layanan masuk pihak ketiga tidak dikenali.');
        }

        $peran = $this->normalizeRole($request->query('peran', 'siswa'));

        if ($peran === 'pembimbing_dudi') {
            return redirect()
                ->route('login')
                ->with('error', 'Akun Pembimbing DUDI dibuat oleh admin. Hubungi admin sekolah untuk mendapatkan akses.');
        }

        $request->session()->put('oauth_peran', $peran);
        $request->session()->put('oauth_provider', $provider);

        try {
            return $this->buildProviderDriver($request, $provider)->redirect();
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->with('error', 'Gagal mengarahkan ke '.$provider.': '.$e->getMessage());
        }
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $provider = strtolower(trim($provider));
        if (! in_array($provider, $this->allowedProviders(), true)) {
            return redirect()
                ->route('login')
                ->with('error', 'Layanan masuk pihak ketiga tidak dikenali.');
        }

        if ($request->filled('error')) {
            $desc = (string) $request->query('error_description', $request->query('error'));

            return redirect()
                ->route('login')
                ->with('error', 'Autentikasi '.$provider.' gagal: '.$desc);
        }

        try {
            $socialUser = $this->buildProviderDriver($request, $provider)->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->with('error', 'Gagal terhubung ke layanan '.$provider.' ('.$e->getMessage().'). Periksa URI redirect: '.$this->resolveRedirectUrl($provider));
        }

        $email = strtolower(trim((string) $socialUser->getEmail()));
        if ($email === '') {
            return redirect()
                ->route('login')
                ->with('error', 'Akun tidak mengembalikan alamat email yang valid.');
        }

        if ($provider === 'belajarid' && ! str_ends_with($email, '.belajar.id') && ! str_ends_with($email, '@belajar.id')) {
            return redirect()
                ->route('login')
                ->with('error', 'Gunakan akun resmi berdomain belajar.id untuk masuk melalui tombol Belajar.id.');
        }

        $peranSession = $this->normalizeRole((string) $request->session()->pull('oauth_peran', 'siswa'));
        $request->session()->forget('oauth_provider');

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

        if ($peranSession === 'admin') {
            return redirect()
                ->route('login')
                ->with('error', 'Akun Admin tidak dapat dibuat melalui login Google/Belajar.id.');
        }

        if ($peranSession === 'pembimbing_dudi') {
            return redirect()
                ->route('login')
                ->with('error', 'Akun Pembimbing DUDI dibuat oleh admin. Hubungi admin sekolah untuk mendapatkan akses.');
        }

        $nama = trim((string) ($socialUser->getName() ?: Str::before($email, '@')));
        $baseUsername = Str::slug(Str::before($email, '@'), '_');
        $prefix = $baseUsername !== '' ? $baseUsername : $peranSession.'_'.Str::lower(Str::random(5));
        $username = $prefix;

        while (User::where('username', $username)->exists()) {
            $username = $prefix.'_'.random_int(10, 999);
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
            }

            return $createdUser;
        });

        Auth::login($newUser, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}

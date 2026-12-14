<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const ROLES = ['siswa', 'guru', 'pembimbing_dudi', 'orang_tua', 'kepala_sekolah', 'admin'];

    public function index(): JsonResponse
    {
        $users = User::diSekolah()
            ->select(['id', 'name', 'username', 'email', 'peran', 'aktif', 'created_at'])
            ->orderBy('name')
            ->paginate(25);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->where('sekolah_id', app(TenantContext::class)->sekolahId())],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'peran' => ['required', Rule::in(self::ROLES)],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        unset($data['password_confirmation']);

        $user = User::create($data + [
            'sekolah_id' => $data['peran'] === 'pembimbing_dudi' ? null : app(TenantContext::class)->sekolahId(),
        ]);

        return response()->json($user->only(['id', 'name', 'username', 'email', 'peran', 'aktif']), 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $user = User::diSekolah()->findOrFail($user->id);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->where('sekolah_id', $user->sekolah_id)->ignore($user->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'peran' => ['sometimes', 'required', Rule::in(self::ROLES)],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        unset($data['password_confirmation']);

        $deactivatingUser = array_key_exists('aktif', $data) && ! filter_var($data['aktif'], FILTER_VALIDATE_BOOLEAN);

        if ($user->is($request->user()) && ($deactivatingUser || (isset($data['peran']) && $data['peran'] !== $user->peran))) {
            return response()->json(['message' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan atau berganti peran. Minta admin lain mengelola akun ini.'], 422);
        }

        $demotingAdmin = $user->peran === 'admin' && isset($data['peran']) && $data['peran'] !== 'admin';

        $updatedUser = DB::transaction(function () use ($data, $deactivatingUser, $demotingAdmin, $user): User|false {
            $lockedUser = User::diSekolah()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->peran === 'admin' && ($deactivatingUser || $demotingAdmin) && $lockedUser->aktif) {
                $activeAdmins = User::diSekolah()->where('peran', 'admin')->where('aktif', true)->orderBy('id')->lockForUpdate()->get(['id']);

                if ($activeAdmins->count() <= 1) {
                    return false;
                }
            }

            $lockedUser->update($data);

            return $lockedUser->refresh();
        });

        if ($updatedUser === false) {
            return response()->json(['message' => 'Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya. Aktifkan admin lain terlebih dahulu.'], 422);
        }

        return response()->json($updatedUser->only(['id', 'name', 'username', 'email', 'peran', 'aktif']));
    }

    public function linkProfile(Request $request, User $user): JsonResponse
    {
        $user = $user->peran === 'pembimbing_dudi' && $user->sekolah_id === null
            ? User::query()->where('peran', 'pembimbing_dudi')->whereNull('sekolah_id')->findOrFail($user->id)
            : User::diSekolah()->findOrFail($user->id);
        $data = $request->validate([
            'profile_type' => ['required', Rule::in(['siswa', 'guru', 'pembimbing_dudi', 'orang_tua'])],
            'profile_id' => ['required', 'integer'],
        ]);

        $profileClass = match ($data['profile_type']) {
            'siswa' => Siswa::class,
            'guru' => Guru::class,
            'pembimbing_dudi' => Dudi::class,
            'orang_tua' => OrangTua::class,
        };

        if ($user->peran !== $data['profile_type']) {
            throw ValidationException::withMessages([
                'profile_type' => 'Jenis profil harus sesuai dengan peran akun.',
            ]);
        }

        $profileId = $data['profile_id'];

        DB::transaction(function () use ($profileClass, $profileId, $user): void {
            $userQuery = $user->peran === 'pembimbing_dudi' && $user->sekolah_id === null
                ? User::query()->where('peran', 'pembimbing_dudi')->whereNull('sekolah_id')
                : User::diSekolah();
            $userQuery->lockForUpdate()->findOrFail($user->id);

            /** @var Model $profile */
            $profile = $profileClass::query()->lockForUpdate()->findOrFail($profileId);

            if ($profile instanceof Dudi) {
                $schoolId = app(TenantContext::class)->sekolahId();
                abort_unless((int) $profile->dibuat_oleh_sekolah_id === (int) $schoolId, 403);
                abort_unless(Sekolah::query()->whereKey($schoolId)->where('aktif', true)->exists(), 403);

                if ($user->dudiProfiles()->where('dudis.id', '<>', $profile->id)->exists()) {
                    throw ValidationException::withMessages([
                        'profile_id' => 'Akun pembimbing DUDI sudah terhubung ke mitra lain.',
                    ]);
                }

                $profile->users()->syncWithoutDetaching([$user->id]);

                if ($profile->user_id === null) {
                    $profile->update(['user_id' => $user->id]);
                }

                return;
            }

            if ($profile->getAttribute('user_id') !== null && (int) $profile->getAttribute('user_id') !== $user->id) {
                throw ValidationException::withMessages([
                    'profile_id' => 'Profil tersebut sudah terhubung ke akun lain.',
                ]);
            }

            $alreadyLinked = match (true) {
                $profile instanceof Siswa => Siswa::query()->where('user_id', $user->id)->where('id', '<>', $profile->id)->exists(),
                $profile instanceof Guru => Guru::query()->where('user_id', $user->id)->where('id', '<>', $profile->id)->exists(),
                $profile instanceof OrangTua => OrangTua::query()->where('user_id', $user->id)->where('id', '<>', $profile->id)->exists(),
                default => false,
            };

            if ($alreadyLinked) {
                throw ValidationException::withMessages([
                    'profile_id' => 'Akun sudah terhubung ke profil lain dengan jenis yang sama.',
                ]);
            }

            $profile->setAttribute('user_id', $user->id);
            $profile->save();
        });

        return response()->json([
            'message' => 'Profil berhasil ditautkan ke akun.',
            'user' => $user->only(['id', 'name', 'username', 'peran']),
            'profile_type' => $data['profile_type'],
            'profile_id' => $profileId,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\Sekolah;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DudiAccountController extends Controller
{
    public function index(): View
    {
        $schoolId = $this->schoolId();
        abort_unless(Sekolah::query()->whereKey($schoolId)->where('aktif', true)->exists(), 403);
        $dudis = Dudi::query()->where('dibuat_oleh_sekolah_id', $schoolId)
            ->whereHas('dibuatOlehSekolah', fn ($query) => $query->where('aktif', true))
            ->with(['users', 'latestPartnershipRequest'])
            ->orderBy('nama_dudi')
            ->paginate(12);
        $availableDudis = Dudi::query()
            ->where('dibuat_oleh_sekolah_id', $schoolId)
            ->where('aktif', true)
            ->orderBy('nama_dudi')
            ->get(['id', 'nama_dudi']);
        $availableUsers = User::query()
            ->where('peran', 'pembimbing_dudi')
            ->where('aktif', true)
            ->whereDoesntHave('dudiProfiles')
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email']);

        return view('admin.dudi-accounts', compact('dudis', 'availableDudis', 'availableUsers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dudi_id' => ['required', 'integer', Rule::exists('dudis', 'id')->where('aktif', true)->where('dibuat_oleh_sekolah_id', $this->schoolId())],
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($data): void {
            $dudi = Dudi::query()->lockForUpdate()->findOrFail($data['dudi_id']);
            $this->authorizeOwner($dudi);
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'peran' => 'pembimbing_dudi',
                'aktif' => true,
            ]);

            $dudi->users()->syncWithoutDetaching([$user->id]);

            if ($dudi->user_id === null) {
                $dudi->update(['user_id' => $user->id]);
            }
        });

        return to_route('admin.dudi-accounts')->with('status', 'Akun Pembimbing DUDI berhasil dibuat dan dihubungkan ke mitra.');
    }

    public function attach(Request $request, Dudi $dudi): RedirectResponse
    {
        $this->authorizeOwner($dudi);
        $data = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('peran', 'pembimbing_dudi')
                    ->where('aktif', true)),
            ],
        ]);

        DB::transaction(function () use ($data, $dudi): void {
            $lockedDudi = Dudi::query()->lockForUpdate()->findOrFail($dudi->id);
            $this->authorizeOwner($lockedDudi);
            $user = User::query()->lockForUpdate()->findOrFail($data['user_id']);

            if (! $lockedDudi->aktif || $user->peran !== 'pembimbing_dudi' || ! $user->aktif) {
                throw ValidationException::withMessages([
                    'user_id' => 'Pilih akun Pembimbing DUDI aktif dan mitra aktif atau menunggu konfirmasi kerja sama.',
                ]);
            }

            if ($user->dudiProfiles()->where('dudis.id', '<>', $lockedDudi->id)->exists()) {
                throw ValidationException::withMessages([
                    'user_id' => 'Akun pembimbing DUDI sudah terhubung ke mitra lain.',
                ]);
            }

            $lockedDudi->users()->syncWithoutDetaching([$user->id]);

            if ($lockedDudi->user_id === null) {
                $lockedDudi->update(['user_id' => $user->id]);
            }
        });

        return to_route('admin.dudi-accounts')->with('status', 'Akun pembimbing yang sudah terdaftar berhasil dihubungkan ke mitra.');
    }

    public function detach(Dudi $dudi, User $user): RedirectResponse
    {
        $this->authorizeOwner($dudi);
        abort_unless($dudi->users()->whereKey($user->id)->exists(), 404);

        DB::transaction(function () use ($dudi, $user): void {
            $lockedDudi = Dudi::query()->lockForUpdate()->findOrFail($dudi->id);
            $this->authorizeOwner($lockedDudi);
            abort_unless($lockedDudi->users()->whereKey($user->id)->exists(), 404);

            $lockedDudi->users()->detach($user->id);

            if ((int) $lockedDudi->user_id === (int) $user->id) {
                $lockedDudi->update([
                    'user_id' => $lockedDudi->users()->orderBy('users.id')->value('users.id'),
                ]);
            }
        });

        return to_route('admin.dudi-accounts')->with('status', 'Akun pembimbing berhasil dilepas dari mitra.');
    }

    private function schoolId(): int
    {
        $schoolId = app(TenantContext::class)->sekolahId();
        abort_if($schoolId === null, 403);

        return $schoolId;
    }

    private function authorizeOwner(Dudi $dudi): void
    {
        $schoolId = $this->schoolId();
        abort_unless((int) $dudi->dibuat_oleh_sekolah_id === $schoolId, 403);
        abort_unless(Sekolah::query()->whereKey($schoolId)->where('aktif', true)->exists(), 403);
    }
}

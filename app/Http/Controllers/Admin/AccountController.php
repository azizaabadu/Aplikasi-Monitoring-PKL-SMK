<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\OrangTua;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use JsonException;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'peran' => ['nullable', Rule::in(array_keys(User::ROLES))],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $roles = ($filters['peran'] ?? null) !== null
            ? [$filters['peran'] => User::ROLES[$filters['peran']]]
            : User::ROLES;
        $accountCountsByRole = $this->accountsForCurrentSchool()
            ->select('peran')
            ->selectRaw('COUNT(*) AS aggregate')
            ->groupBy('peran')
            ->pluck('aggregate', 'peran');
        $accountsByRole = collect(array_keys($roles))->mapWithKeys(function (string $role) use ($filters): array {
            $accounts = $this->accountsForCurrentSchool()
                ->with(['siswa', 'guru', 'dudi', 'dudiProfiles', 'orangTua.siswa'])
                ->where('peran', $role)
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('aktif', $status === 'aktif'))
                ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%');
                }))
                ->orderBy('name')
                ->paginate(5, ['*'], 'page_'.$role)
                ->appends($filters);

            return [$role => $accounts];
        });
        $totalAccounts = $accountsByRole->sum(fn ($accounts): int => $accounts->total());

        return view('admin.accounts.index', [
            'accountsByRole' => $accountsByRole,
            'accountCountsByRole' => $accountCountsByRole,
            'roles' => $roles,
            'filters' => $filters,
            'totalAccounts' => $totalAccounts,
            'credentials' => $this->pullCredentials($request),
        ]);
    }

    public function create(): View
    {
        return view('admin.accounts.form', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $role = $request->validate([
            'peran' => ['required', Rule::in(array_keys(User::ROLES))],
        ])['peran'];
        $data = $request->validate($this->accountRules($role));

        $user = DB::transaction(function () use ($data, $role): User {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => null,
                'password' => Hash::make($data['password']),
                'peran' => $role,
                'aktif' => true,
                'sekolah_id' => $role === 'pembimbing_dudi' ? null : app(TenantContext::class)->sekolahId(),
            ]);

            $this->saveProfile($user, $role, $data);

            return $user;
        });

        return $this->redirectWithCredentials($user, $data['password'], 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $user = $this->findAccountForManagement($user);
        $user->load(['siswa', 'guru', 'dudi', 'dudiProfiles', 'orangTua']);

        return view('admin.accounts.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $user = $this->findAccountForManagement($user);
        if ($request->input('peran') !== null && $request->input('peran') !== $user->peran) {
            if ($user->is($request->user())) {
                return back()->with('error', 'Peran akun sendiri tidak dapat diubah. Minta admin lain mengelola akun ini.');
            }

            abort(403);
        }

        $data = $request->validate($this->accountRules($user->peran, $user));

        DB::transaction(function () use ($data, $user): void {
            $user->update([
                'name' => $data['name'],
                'username' => $data['username'],
            ]);

            $this->saveProfile($user, $user->peran, $data);
        });

        return redirect()->route('admin.accounts.index')->with('status', 'Perubahan akun berhasil disimpan.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $user = $this->findAccountForManagement($user);
        $password = Str::random(20);

        $user->update([
            'password' => Hash::make($password),
            'remember_token' => null,
        ]);

        return $this->redirectWithCredentials($user, $password, 'Password berhasil direset. Salin password ini sekarang.');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $user = $this->findAccountForManagement($user);
        $data = $request->validate([
            'aktif' => ['required', 'boolean'],
        ]);
        $isActive = filter_var($data['aktif'], FILTER_VALIDATE_BOOLEAN);

        if (! $isActive && $user->is($request->user())) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan. Minta admin lain mengelola akun ini.');
        }

        $error = DB::transaction(function () use ($isActive, $user): ?string {
            $lockedUser = $this->accountsForCurrentSchool()->lockForUpdate()->findOrFail($user->id);

            if (! $isActive && $lockedUser->peran === 'admin' && $lockedUser->aktif) {
                $activeAdmins = $this->accountsForCurrentSchool()->where('peran', 'admin')->where('aktif', true)->orderBy('id')->lockForUpdate()->get(['id']);

                if ($activeAdmins->count() <= 1) {
                    return 'Admin aktif terakhir tidak dapat dinonaktifkan. Aktifkan admin lain terlebih dahulu.';
                }
            }

            $lockedUser->update(['aktif' => $isActive]);

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()->route('admin.accounts.index')->with('status', $isActive ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?User $user = null): array
    {
        return [
            'user' => $user,
            'roles' => User::ROLES,
            'studentOptions' => Siswa::query()->orderBy('nama')->get(['id', 'nama', 'nis', 'kelas']),
            'teacherOptions' => Guru::query()->whereHas('user', fn (Builder $query) => $query->where('aktif', true))->orderBy('nama')->get(['id', 'nama', 'nip']),
            'jurusanOptions' => $this->availableMajors(),
            'dudiOptions' => Dudi::query()
                ->where('aktif', true)
                ->where('dibuat_oleh_sekolah_id', app(TenantContext::class)->sekolahId())
                ->whereHas('kemitraanSekolah', fn (Builder $query) => $query->where('sekolah_id', app(TenantContext::class)->sekolahId())->where('status', 'aktif'))
                ->orderBy('nama_dudi')
                ->get(['id', 'nama_dudi']),
            'linkedStudentIds' => $user?->orangTua->pluck('siswa_id')->all() ?? [],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function availableMajors(): array
    {
        return Jurusan::query()
            ->pluck('nama_jurusan')
            ->merge(Siswa::query()
                ->whereNotNull('jurusan')
                ->where('jurusan', '<>', '')
                ->distinct()
                ->pluck('jurusan'))
            ->map(fn (string $major): string => trim($major))
            ->filter()
            ->unique(fn (string $major): string => mb_strtolower($major))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    private function accountsForCurrentSchool(): Builder
    {
        $sekolahId = app(TenantContext::class)->sekolahId();

        return User::query()->where(function (Builder $query) use ($sekolahId): void {
            $query->where('sekolah_id', $sekolahId)
                ->orWhere(function (Builder $dudiAccounts) use ($sekolahId): void {
                    $dudiAccounts->where('peran', 'pembimbing_dudi')
                        ->whereNull('sekolah_id')
                        ->whereHas('dudiProfiles', fn (Builder $dudi) => $dudi
                            ->where('dibuat_oleh_sekolah_id', $sekolahId)
                            ->whereHas('dibuatOlehSekolah', fn (Builder $school) => $school->where('aktif', true)));
                });
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function accountRules(string $role, ?User $user = null): array
    {
        $sekolahId = app(TenantContext::class)->sekolahId();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:100', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
        ];

        if ($user === null) {
            $rules['password'] = ['required', 'string', 'min:8', 'max:255'];
        }

        return $rules + match ($role) {
            'siswa' => [
                'nis' => ['required', 'string', 'max:255', Rule::unique('siswas', 'nis')->where('sekolah_id', $sekolahId)->ignore($user?->siswa?->id)],
                'kelas' => ['required', 'string', 'max:255'],
                'jurusan' => ['required', 'string', 'max:255', Rule::in($this->availableMajors())],
                'alamat' => ['nullable', 'string', 'max:5000'],
                'kontak' => ['nullable', 'string', 'max:255'],
                'guru_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('gurus', 'id')->where('sekolah_id', $sekolahId),
                    function (string $attribute, mixed $value, \Closure $fail) use ($sekolahId): void {
                        if ($value !== null && ! Guru::query()->whereKey($value)->where('sekolah_id', $sekolahId)->whereHas('user', fn (Builder $query) => $query->where('aktif', true))->exists()) {
                            $fail('Pilih guru pembimbing aktif dari sekolah ini.');
                        }
                    },
                ],
                'dudi_id' => ['prohibited'],
            ],
            'orang_tua' => [
                'siswa_ids' => ['required', 'array', 'min:1'],
                'siswa_ids.*' => ['required', 'integer', 'distinct', Rule::exists('siswas', 'id')->where('sekolah_id', $sekolahId)],
                'nama_ayah' => ['nullable', 'string', 'max:255'],
                'nama_ibu' => ['nullable', 'string', 'max:255'],
                'nama_wali' => ['nullable', 'string', 'max:255'],
                'kontak' => ['nullable', 'string', 'max:255'],
                'alamat' => ['nullable', 'string', 'max:5000'],
            ],
            'guru' => [
                'nip' => ['nullable', 'string', 'max:255', Rule::unique('gurus', 'nip')->where('sekolah_id', $sekolahId)->ignore($user?->guru?->id)],
                'kontak' => ['nullable', 'string', 'max:255'],
            ],
            'pembimbing_dudi' => [
                'dudi_id' => [
                    'required',
                    'integer',
                    Rule::exists('dudis', 'id')->where('aktif', true),
                    function (string $attribute, mixed $value, \Closure $fail) use ($sekolahId): void {
                        $isOwnedDudi = Dudi::query()
                            ->whereKey($value)
                            ->where('dibuat_oleh_sekolah_id', $sekolahId)
                            ->whereHas('dibuatOlehSekolah', fn (Builder $school) => $school->where('aktif', true))
                            ->exists();

                        if (! $isOwnedDudi) {
                            $fail('Akun DUDI hanya dapat dikelola oleh sekolah pembuat profilnya.');
                        }
                    },
                ],
            ],
            'admin', 'kepala_sekolah' => [],
            default => throw new \InvalidArgumentException('Role akun tidak dikenal.'),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveProfile(User $user, string $role, array $data): void
    {
        if ($role === 'siswa') {
            $profile = $user->siswa ?? new Siswa;
            $profile->fill([
                'user_id' => $user->id,
                'nis' => $data['nis'],
                'nama' => $data['name'],
                'kelas' => $data['kelas'],
                'jurusan' => $data['jurusan'],
                'alamat' => $data['alamat'] ?? null,
                'kontak' => $data['kontak'] ?? null,
                'guru_id' => $data['guru_id'] ?? null,
            ])->save();

            return;
        }

        if ($role === 'orang_tua') {
            $studentIds = array_map('intval', $data['siswa_ids']);
            $existingProfiles = $user->orangTua()->get()->keyBy('siswa_id');

            foreach ($studentIds as $studentId) {
                $profile = $existingProfiles->get($studentId) ?? new OrangTua;
                $profile->fill([
                    'user_id' => $user->id,
                    'siswa_id' => $studentId,
                    'nama_ayah' => $data['nama_ayah'] ?? null,
                    'nama_ibu' => $data['nama_ibu'] ?? null,
                    'nama_wali' => $data['nama_wali'] ?? null,
                    'kontak' => $data['kontak'] ?? null,
                    'alamat' => $data['alamat'] ?? null,
                ])->save();
            }

            $user->orangTua()->whereNotIn('siswa_id', $studentIds)->delete();

            return;
        }

        if ($role === 'guru') {
            $profile = $user->guru ?? new Guru;
            $profile->fill([
                'user_id' => $user->id,
                'nip' => $data['nip'] ?? null,
                'nama' => $data['name'],
                'kontak' => $data['kontak'] ?? null,
            ])->save();

            return;
        }

        if ($role === 'pembimbing_dudi') {
            $dudi = Dudi::query()->findOrFail($data['dudi_id']);
            $user->dudiProfiles()->sync([$dudi->id]);

            if ($dudi->user_id === null) {
                $dudi->update(['user_id' => $user->id]);
            }
        }
    }

    private function redirectWithCredentials(User $user, string $password, string $status): RedirectResponse
    {
        $payload = Crypt::encryptString(json_encode([
            'username' => $user->username,
            'password' => $password,
            'name' => $user->name,
            'role' => User::ROLES[$user->peran],
        ], JSON_THROW_ON_ERROR));

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', $status)
            ->with('admin_account_credentials', $payload);
    }

    private function findAccountForManagement(User $user): User
    {
        if ($user->peran === 'pembimbing_dudi') {
            $schoolId = app(TenantContext::class)->sekolahId();
            $dudi = $user->dudiProfiles()->first();
            abort_unless($dudi !== null && (int) $dudi->dibuat_oleh_sekolah_id === (int) $schoolId, 403);
            abort_unless(Sekolah::query()->whereKey($schoolId)->where('aktif', true)->exists(), 403);

            return $user;
        }

        return $this->accountsForCurrentSchool()->findOrFail($user->id);
    }

    /**
     * @return array<string, string>|null
     */
    private function pullCredentials(Request $request): ?array
    {
        $payload = $request->session()->pull('admin_account_credentials');

        if (! is_string($payload)) {
            return null;
        }

        try {
            $credentials = json_decode(Crypt::decryptString($payload), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException|DecryptException) {
            return null;
        }

        return is_array($credentials) ? $credentials : null;
    }
}

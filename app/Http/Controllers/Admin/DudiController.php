<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Sekolah;
use App\Support\DudiDirectoryService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DudiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $schoolId = $this->schoolId();
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $dudis = Dudi::query()
            ->with(['kemitraanSekolah' => fn ($query) => $query->where('sekolah_id', $schoolId)])
            ->when($search, fn (Builder $query, string $term) => $query->where(function (Builder $query) use ($term): void {
                $query->where('nama_dudi', 'like', '%'.$term.'%')
                    ->orWhere('alamat', 'like', '%'.$term.'%')
                    ->orWhere('nomor_identitas_usaha', 'like', '%'.$term.'%');
            }))
            ->orderBy('nama_dudi')
            ->paginate(20);

        return response()->json($dudis->through(fn (Dudi $dudi): array => $this->publicProfile($dudi, $schoolId)));
    }

    public function store(Request $request, DudiDirectoryService $directory): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'nama_dudi' => ['required', 'string', 'max:255'],
            'nomor_identitas_usaha' => ['nullable', 'string', 'max:255', Rule::unique('dudis', 'nomor_identitas_usaha')],
            'bidang_usaha' => ['nullable', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'pimpinan' => ['required', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'jurusan' => ['nullable', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')],
            'password' => ['nullable', 'string', 'min:12', 'max:255'],
        ]);
        $data['nomor_identitas_usaha'] = $directory->normalizeIdentity((string) ($data['nomor_identitas_usaha'] ?? '')) ?: null;
        if ($data['nomor_identitas_usaha'] !== null && Dudi::query()->where('nomor_identitas_usaha', $data['nomor_identitas_usaha'])->exists()) {
            throw ValidationException::withMessages(['nomor_identitas_usaha' => 'Nomor identitas usaha sudah dipakai. Pilih DUDI yang sudah terdaftar.']);
        }

        $similar = $directory->similarProfiles($data['nama_dudi'], $data['alamat']);
        if ($similar->isNotEmpty()) {
            throw ValidationException::withMessages([
                'nama_dudi' => 'Ada DUDI dengan nama atau alamat yang mirip. Pilih DUDI dari menu Mitra DUDI untuk mengajukan kemitraan.',
            ]);
        }

        $password = $data['password'] ?? Str::random(20);
        $created = $directory->createForSchool([
            'name' => $data['pimpinan'],
            'username' => $data['username'],
            'password' => $password,
            'nama_dudi' => $data['nama_dudi'],
            'nomor_identitas_usaha' => $data['nomor_identitas_usaha'] ?? null,
            'bidang_usaha' => $data['bidang_usaha'] ?? null,
            'alamat' => $data['alamat'],
            'pimpinan' => $data['pimpinan'],
            'kontak' => $data['kontak'] ?? null,
            'jurusan' => $data['jurusan'] ?? null,
            'kuota' => null,
        ], $this->schoolId());

        if (! $request->expectsJson()) {
            return to_route('admin.dudi-mou')->with('status', 'Profil dan akun DUDI berhasil dibuat.');
        }

        return response()->json([
            'dudi' => $this->publicProfile($created['dudi'], $this->schoolId()),
            'credentials' => ['username' => $created['user']->username, 'password' => $password],
        ], 201);
    }

    public function show(Dudi $dudi): JsonResponse
    {
        return response()->json($this->publicProfile($dudi, $this->schoolId()));
    }

    public function update(Request $request, Dudi $dudi, DudiDirectoryService $directory): JsonResponse|RedirectResponse
    {
        $schoolId = $this->schoolId();
        $this->authorizeOwner($dudi, $schoolId);
        $data = $request->validate([
            'nama_dudi' => ['required', 'string', 'max:255'],
            'nomor_identitas_usaha' => ['nullable', 'string', 'max:255', Rule::unique('dudis', 'nomor_identitas_usaha')->ignore($dudi->id)],
            'bidang_usaha' => ['nullable', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'pimpinan' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'jurusan' => ['nullable', 'string', 'max:100'],
        ]);
        $data['nomor_identitas_usaha'] = $directory->normalizeIdentity((string) ($data['nomor_identitas_usaha'] ?? '')) ?: null;
        if ($data['nomor_identitas_usaha'] !== null && Dudi::query()
            ->where('nomor_identitas_usaha', $data['nomor_identitas_usaha'])
            ->where('id', '<>', $dudi->id)
            ->exists()) {
            throw ValidationException::withMessages(['nomor_identitas_usaha' => 'Nomor identitas usaha sudah dipakai oleh DUDI lain.']);
        }
        $similar = $directory->similarProfiles($data['nama_dudi'], $data['alamat'])
            ->reject(fn (Dudi $candidate): bool => $candidate->is($dudi));
        if ($similar->isNotEmpty()) {
            throw ValidationException::withMessages(['nama_dudi' => 'Nama atau alamat mirip dengan DUDI lain. Periksa direktori sebelum menyimpan.']);
        }

        DB::transaction(function () use ($data, $dudi, $directory): void {
            $dudi->fill($data);
            $dudi->forceFill(['nama_normalisasi' => $directory->normalizeName($data['nama_dudi'])])->save();
        });

        if (! $request->expectsJson()) {
            return to_route('admin.dudi-mou')->with('status', 'Profil DUDI diperbarui.');
        }

        return response()->json($this->publicProfile($dudi->refresh(), $schoolId));
    }

    private function authorizeOwner(Dudi $dudi, int $schoolId): void
    {
        abort_unless((int) $dudi->dibuat_oleh_sekolah_id === $schoolId, 403);
        abort_unless(Sekolah::query()->whereKey($schoolId)->where('aktif', true)->exists(), 403);
    }

    private function schoolId(): int
    {
        $schoolId = app(TenantContext::class)->sekolahId();
        abort_if($schoolId === null, 403);

        return $schoolId;
    }

    /** @return array<string, mixed> */
    private function publicProfile(Dudi $dudi, int $schoolId): array
    {
        $partnership = DudiSekolah::query()->where('dudi_id', $dudi->id)->where('sekolah_id', $schoolId)->first();

        return [
            'id' => $dudi->id,
            'nama_dudi' => $dudi->nama_dudi,
            'nomor_identitas_usaha' => $dudi->nomor_identitas_usaha,
            'bidang_usaha' => $dudi->bidang_usaha,
            'alamat' => $dudi->alamat,
            'kontak' => $dudi->kontak,
            'aktif' => $dudi->aktif,
            'kemitraan_sekolah' => $partnership?->only(['status', 'tanggal']),
        ];
    }
}

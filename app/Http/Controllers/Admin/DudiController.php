<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DudiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $dudis = Dudi::query()
            ->whereDoesntHave('cancellationRequests', fn ($query) => $query->where('status', 'dikonfirmasi'))
            ->with('user:id,name,username,peran,aktif')
            ->with('users:id,name,username,peran,aktif')
            ->withCount('penempatans')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('nama_dudi', 'like', '%'.$request->string('search')->toString().'%');
            })
            ->orderBy('nama_dudi')
            ->paginate(20);

        return response()->json($dudis);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);
        $dudi = DB::transaction(function () use ($data, $request): Dudi {
            $dudi = Dudi::create(array_merge(Arr::except($data, ['user_ids']), ['aktif' => false]));
            $dudi->dibuat_oleh_sekolah_id = app(TenantContext::class)->sekolahId();
            $dudi->save();
            $this->syncAccounts($dudi, $data);
            $dudi->partnershipRequests()->create([
                'requested_by' => $request->user()->id,
                'status' => 'menunggu',
                'requested_at' => now(),
            ]);

            return $dudi;
        });

        return response()->json($dudi->load(['user:id,name,username,peran,aktif', 'users:id,name,username,peran,aktif', 'latestPartnershipRequest']), 201);
    }

    public function show(Dudi $dudi): JsonResponse
    {
        return response()->json($dudi->load(['user:id,name,username,peran,aktif', 'users:id,name,username,peran,aktif']));
    }

    public function update(Request $request, Dudi $dudi): JsonResponse
    {
        abort_unless((int) $dudi->dibuat_oleh_sekolah_id === (int) app(TenantContext::class)->sekolahId(), 404);
        $data = $this->validatedData($request, $dudi);
        DB::transaction(function () use ($data, $dudi): void {
            $dudi->update(Arr::except($data, ['user_ids']));
            $this->syncAccounts($dudi, $data);
        });

        return response()->json($dudi->refresh()->load(['user:id,name,username,peran,aktif', 'users:id,name,username,peran,aktif']));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Dudi $dudi = null): array
    {
        $uniqueAccount = Rule::unique('dudis', 'user_id');
        $required = $dudi === null ? 'required' : 'sometimes';

        if ($dudi !== null) {
            $uniqueAccount->ignore($dudi->id);
        }

        $data = $request->validate([
            'nama_dudi' => [$required, 'string', 'max:255'],
            'bidang_usaha' => ['nullable', 'string', 'max:255'],
            'alamat' => [$required, 'string', 'max:5000'],
            'pimpinan' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'jurusan' => ['nullable', 'string', 'max:100'],
            'kuota' => [$required, 'integer', 'min:0'],
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('peran', 'pembimbing_dudi')->where('aktif', true),
                $uniqueAccount,
            ],
            'user_ids' => ['sometimes', 'array'],
            'user_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('peran', 'pembimbing_dudi')->where('aktif', true),
            ],
        ]);

        $userIds = collect($data['user_ids'] ?? [])
            ->when(! empty($data['user_id']), fn ($ids) => $ids->push((int) $data['user_id']))
            ->unique()
            ->values();

        if ($userIds->isNotEmpty()) {
            $accountQuery = User::query()
                ->whereIn('id', $userIds)
                ->whereHas('dudiProfiles', function ($query) use ($dudi): void {
                    if ($dudi !== null) {
                        $query->where('dudis.id', '<>', $dudi->id);
                    }
                });

            if ($accountQuery->exists()) {
                throw ValidationException::withMessages([
                    'user_ids' => 'Setiap akun pembimbing hanya dapat terhubung ke satu mitra DUDI.',
                ]);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncAccounts(Dudi $dudi, array $data): void
    {
        if (array_key_exists('user_ids', $data)) {
            $userIds = collect($data['user_ids'])
                ->when(! empty($data['user_id']), fn ($ids) => $ids->push((int) $data['user_id']))
                ->unique()
                ->values()
                ->all();

            $dudi->users()->sync($userIds);

            return;
        }

        if (! empty($data['user_id'])) {
            $dudi->users()->syncWithoutDetaching([(int) $data['user_id']]);
        }
    }
}

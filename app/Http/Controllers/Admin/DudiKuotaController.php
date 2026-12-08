<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DudiKuotaController extends Controller
{
    public function show(Request $request, Dudi $dudi, int $periodePklId): JsonResponse
    {
        $schoolId = $this->schoolId($request);
        app(TenantContext::class)->setSekolahId($schoolId);
        $periodePkl = PeriodePkl::withoutGlobalScope('sekolah')->where('sekolah_id', $schoolId)->findOrFail($periodePklId);
        $this->ensureActivePartnership($dudi, $schoolId);
        $quota = DudiKuota::withoutGlobalScope('sekolah')
            ->where('sekolah_id', $schoolId)
            ->where('dudi_id', $dudi->id)
            ->where('periode_pkl_id', $periodePkl->id)
            ->firstOrFail();

        return response()->json($this->quotaPayload($quota, $dudi, $periodePkl, $schoolId));
    }

    public function update(Request $request, Dudi $dudi, int $periodePklId): JsonResponse|RedirectResponse
    {
        $schoolId = $this->schoolId($request);
        app(TenantContext::class)->setSekolahId($schoolId);
        $periodePkl = PeriodePkl::withoutGlobalScope('sekolah')->where('sekolah_id', $schoolId)->findOrFail($periodePklId);
        $this->ensureActivePartnership($dudi, $schoolId);
        $data = $request->validate([
            'kuota' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        $quota = DB::transaction(function () use ($dudi, $periodePkl, $data, $schoolId): DudiKuota {
            $lockedDudi = Dudi::query()->lockForUpdate()->findOrFail($dudi->id);

            if (! $lockedDudi->aktif) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'Kuota tidak dapat diatur untuk DUDI nonaktif.',
                ]);
            }

            $quota = DudiKuota::withoutGlobalScope('sekolah')
                ->where('sekolah_id', $schoolId)
                ->where('dudi_id', $lockedDudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->lockForUpdate()
                ->first();

            $currentPlacements = Penempatan::withoutGlobalScope('sekolah')
                ->where('sekolah_id', $schoolId)
                ->where('dudi_id', $lockedDudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', '<>', 'ditolak')
                ->count();

            if ($data['kuota'] < $currentPlacements) {
                throw ValidationException::withMessages([
                    'kuota' => 'Kuota tidak boleh lebih kecil daripada jumlah siswa yang sudah ditempatkan.',
                ]);
            }

            if ($quota === null) {
                return DudiKuota::create([
                    'sekolah_id' => $schoolId,
                    'dudi_id' => $lockedDudi->id,
                    'periode_pkl_id' => $periodePkl->id,
                    'kuota' => $data['kuota'],
                ]);
            }

            $quota->update(['kuota' => $data['kuota']]);

            return $quota->refresh();
        });

        if (! $request->expectsJson()) {
            return to_route('admin.dudi-mou')->with('status', 'Kuota sekolah untuk periode ini diperbarui.');
        }

        return response()->json($this->quotaPayload($quota, $dudi, $periodePkl, $schoolId));
    }

    private function ensureActivePartnership(Dudi $dudi, int $schoolId): void
    {
        abort_unless(DudiSekolah::query()
            ->where('sekolah_id', $schoolId)
            ->where('dudi_id', $dudi->id)
            ->where('status', 'aktif')
            ->exists(), 404);
    }

    private function schoolId(Request $request): int
    {
        $schoolId = $request->user()?->sekolah_id;
        abort_if($schoolId === null, 403);

        return (int) $schoolId;
    }

    /** @return array<string, mixed> */
    private function quotaPayload(DudiKuota $quota, Dudi $dudi, PeriodePkl $periodePkl, int $schoolId): array
    {
        return [
            'id' => $quota->id,
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $periodePkl->id,
            'kuota' => $quota->kuota,
            'dudi' => ['id' => $dudi->id, 'nama_dudi' => $dudi->nama_dudi],
            'periode_pkl' => ['id' => $periodePkl->id, 'tahun_ajaran' => $periodePkl->tahun_ajaran],
        ];
    }
}

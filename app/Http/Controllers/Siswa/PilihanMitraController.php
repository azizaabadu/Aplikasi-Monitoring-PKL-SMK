<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\PeriodePkl;
use App\Models\PilihanMitra;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PilihanMitraController extends Controller
{
    public function create(Request $request): View
    {
        $siswa = $request->user()->siswa()->first();
        $periodePkl = PeriodePkl::query()
            ->where('status', 'pengajuan')
            ->latest('tanggal_mulai')
            ->first();
        $pilihan = collect();
        $dudis = collect();
        $alreadyPlaced = false;

        if ($siswa !== null && $periodePkl !== null) {
            $alreadyPlaced = $siswa->penempatans()
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', '<>', 'ditolak')
                ->exists();
            $pilihan = PilihanMitra::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->with('dudi:id,nama_dudi')
                ->orderBy('prioritas')
                ->get();

            $dudis = Dudi::query()
                ->availableForPlacement()
                ->whereHas('kuotas', fn ($query) => $query
                    ->where('periode_pkl_id', $periodePkl->id)
                    ->where('kuota', '>', 0))
                ->with(['kuotas' => fn ($query) => $query->where('periode_pkl_id', $periodePkl->id)])
                ->withCount(['penempatans as jumlah_ditempatkan' => fn ($query) => $query
                    ->where('periode_pkl_id', $periodePkl->id)
                    ->where('status', '<>', 'ditolak')])
                ->orderBy('nama_dudi')
                ->get(['id', 'nama_dudi', 'bidang_usaha', 'alamat', 'kontak', 'jurusan'])
                ->filter(fn (Dudi $dudi): bool => $this->supportsMajor($dudi, $siswa->jurusan))
                ->values();
        }

        return view('siswa.pilihan-mitra', compact('siswa', 'periodePkl', 'pilihan', 'dudis', 'alreadyPlaced'));
    }

    public function index(Request $request, PeriodePkl $periodePkl): JsonResponse
    {
        $siswa = $request->user()->siswa()->firstOrFail();

        $pilihan = PilihanMitra::query()
            ->where('siswa_id', $siswa->id)
            ->where('periode_pkl_id', $periodePkl->id)
            ->with('dudi:id,nama_dudi,alamat,kontak,aktif')
            ->orderBy('prioritas')
            ->get();

        return response()->json([
            'periode' => $periodePkl->only(['id', 'tahun_ajaran', 'status', 'maks_pilihan_mitra']),
            'pilihan' => $pilihan,
        ]);
    }

    public function update(Request $request, PeriodePkl $periodePkl): JsonResponse|RedirectResponse
    {
        if ($periodePkl->status !== 'pengajuan') {
            throw ValidationException::withMessages([
                'periode' => 'Pilihan mitra hanya dapat diubah saat periode berstatus pengajuan.',
            ]);
        }

        $submittedDudiIds = $request->input('dudi_ids', []);

        if (is_array($submittedDudiIds)) {
            $request->merge([
                'dudi_ids' => array_values(array_filter(
                    $submittedDudiIds,
                    static fn (mixed $dudiId): bool => filled($dudiId),
                )),
            ]);
        }

        $data = $request->validate([
            'dudi_ids' => ['required', 'array', 'min:1', 'max:'.$periodePkl->maks_pilihan_mitra],
            'dudi_ids.*' => ['required', 'integer', 'distinct', 'exists:dudis,id'],
        ]);

        $siswaId = $request->user()->siswa()->value('id');

        if ($siswaId === null) {
            throw (new ModelNotFoundException)->setModel(Siswa::class);
        }

        $pilihan = DB::transaction(function () use ($data, $periodePkl, $siswaId) {
            $siswa = Siswa::query()->lockForUpdate()->findOrFail($siswaId);

            if ($siswa->penempatans()
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', '<>', 'ditolak')
                ->exists()) {
                throw ValidationException::withMessages([
                    'periode' => 'Pilihan tidak dapat diubah setelah siswa ditempatkan.',
                ]);
            }

            $existingDudiIds = PilihanMitra::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->pluck('dudi_id')
                ->map(static fn (mixed $dudiId): int => (int) $dudiId)
                ->all();
            $selectedDudis = Dudi::query()
                ->whereIn('id', $data['dudi_ids'])
                ->availableForPlacement()
                ->whereHas('kuotas', fn ($query) => $query
                    ->where('periode_pkl_id', $periodePkl->id)
                    ->where('kuota', '>', 0))
                ->with(['kuotas' => fn ($query) => $query->where('periode_pkl_id', $periodePkl->id)])
                ->withCount(['penempatans as jumlah_ditempatkan' => fn ($query) => $query
                    ->where('periode_pkl_id', $periodePkl->id)
                    ->where('status', '<>', 'ditolak')])
                ->get();

            if ($selectedDudis->count() !== count($data['dudi_ids'])
                || $selectedDudis->contains(fn (Dudi $dudi): bool => ! $this->supportsMajor($dudi, $siswa->jurusan)
                    || (($dudi->kuotas->first()?->kuota ?? 0) <= $dudi->jumlah_ditempatkan
                        && ! in_array($dudi->id, $existingDudiIds, true)))) {
                throw ValidationException::withMessages([
                    'dudi_ids' => 'Pilih mitra aktif yang menerima jurusan Anda dan masih memiliki sisa kuota.',
                ]);
            }

            PilihanMitra::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->delete();

            foreach ($data['dudi_ids'] as $index => $dudiId) {
                PilihanMitra::create([
                    'siswa_id' => $siswa->id,
                    'periode_pkl_id' => $periodePkl->id,
                    'dudi_id' => $dudiId,
                    'prioritas' => $index + 1,
                ]);
            }

            return PilihanMitra::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->with('dudi:id,nama_dudi')
                ->orderBy('prioritas')
                ->get();
        });

        if ($request->expectsJson()) {
            return response()->json(['pilihan' => $pilihan]);
        }

        return to_route('siswa.pilihan-mitra.page')->with('status', 'Urutan pilihan mitra berhasil disimpan.');
    }

    private function supportsMajor(Dudi $dudi, ?string $major): bool
    {
        if ($major === null || trim($dudi->jurusan ?? '') === '') {
            return false;
        }

        $acceptedMajors = preg_split('/[,;|]/u', $dudi->jurusan, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $normalizedAcceptedMajors = array_map(static fn (string $acceptedMajor): string => mb_strtolower(trim($acceptedMajor)), $acceptedMajors);

        return in_array(mb_strtolower(trim($major)), $normalizedAcceptedMajors, true);
    }
}

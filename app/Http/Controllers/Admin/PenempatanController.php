<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenempatanController extends Controller
{
    public function manage(): View
    {
        $periodePkl = PeriodePkl::query()
            ->whereIn('status', ['pengajuan', 'berjalan'])
            ->orderByRaw("CASE WHEN status = 'pengajuan' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_mulai')
            ->first();

        $siswas = $periodePkl
            ? Siswa::query()->with(['penempatans' => fn ($query) => $query
                ->where('periode_pkl_id', $periodePkl->id)
                ->with('dudi:id,nama_dudi'), 'pilihanMitras' => fn ($query) => $query
                ->where('periode_pkl_id', $periodePkl->id)
                ->with('dudi:id,nama_dudi')->orderBy('prioritas')])->orderBy('nama')->paginate(25)
            : collect();
        $dudis = Dudi::query()->where('aktif', true)->orderBy('nama_dudi')->get(['id', 'nama_dudi']);

        return view('admin.penempatan', compact('periodePkl', 'siswas', 'dudis'));
    }

    public function manajemenSiswa(): View
    {
        $periodePkl = PeriodePkl::query()
            ->whereIn('status', ['pengajuan', 'berjalan'])
            ->orderByRaw("CASE WHEN status = 'pengajuan' THEN 0 ELSE 1 END")
            ->latest('tanggal_mulai')
            ->first();
        $siswasBelumDitempatkan = $periodePkl
            ? Siswa::query()
                ->whereDoesntHave('penempatans', fn ($query) => $query->where('periode_pkl_id', $periodePkl->id))
                ->with(['pilihanMitras' => fn ($query) => $query->where('periode_pkl_id', $periodePkl->id)->with('dudi')])
                ->orderBy('nama')
                ->get(['id', 'nis', 'nama', 'kelas', 'jurusan'])
            : collect();
        $siswas = $siswasBelumDitempatkan->filter(fn (Siswa $siswa): bool => $siswa->pilihanMitras->isNotEmpty())->values();
        $penempatans = $periodePkl
            ? Penempatan::query()
                ->where('periode_pkl_id', $periodePkl->id)
                ->with(['siswa.guru', 'siswa.pilihanMitras.dudi', 'dudi'])
                ->latest()
                ->get()
            : collect();
        $totalBelumDitempatkan = $periodePkl
            ? Siswa::query()->whereDoesntHave('penempatans', fn ($query) => $query->where('periode_pkl_id', $periodePkl->id))->count()
            : Siswa::query()->count();
        $penempatanMenunggu = $penempatans->where('status', 'menunggu_persetujuan')->count();
        $penempatanDisetujui = $penempatans->where('status', 'disetujui')->count();
        $dudis = Dudi::query()->where('aktif', true)->orderBy('nama_dudi')->get(['id', 'nama_dudi']);

        return view('admin.manajemen-siswa', compact(
            'periodePkl',
            'siswas',
            'siswasBelumDitempatkan',
            'penempatans',
            'totalBelumDitempatkan',
            'penempatanMenunggu',
            'penempatanDisetujui',
            'dudis'
        ));
    }

    public function index(PeriodePkl $periodePkl): JsonResponse
    {
        $penempatans = Penempatan::query()
            ->where('periode_pkl_id', $periodePkl->id)
            ->with([
                'siswa:id,nis,nama',
                'dudi:id,nama_dudi',
                'penetap:id,name',
            ])
            ->latest()
            ->paginate(25);

        return response()->json($penempatans);
    }

    public function store(Request $request, PeriodePkl $periodePkl): JsonResponse|RedirectResponse
    {
        if (! in_array($periodePkl->status, ['pengajuan', 'berjalan'], true)) {
            throw ValidationException::withMessages([
                'periode' => 'Penempatan hanya dapat dibuat saat periode berstatus pengajuan atau berjalan.',
            ]);
        }

        $data = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswas,id'],
            'dudi_id' => ['required', 'integer', 'exists:dudis,id'],
            'hari_kerja' => ['sometimes', 'array', 'min:1', 'max:7'],
            'hari_kerja.*' => ['required', 'integer', 'between:1,7', 'distinct'],
        ]);
        $hariKerja = $data['hari_kerja'] ?? [1, 2, 3, 4, 5];

        $penempatan = DB::transaction(function () use ($data, $hariKerja, $periodePkl, $request): Penempatan {
            $siswa = Siswa::query()->lockForUpdate()->findOrFail($data['siswa_id']);

            if (Penempatan::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'siswa_id' => 'Siswa sudah memiliki penempatan pada periode ini.',
                ]);
            }

            $dudi = Dudi::query()->whereKey($data['dudi_id'])->where('aktif', true)->first();

            if ($dudi === null) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'DUDI tidak ditemukan atau sudah nonaktif.',
                ]);
            }

            $kuota = DudiKuota::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->lockForUpdate()
                ->first();

            $batasKuota = $kuota?->kuota ?? $dudi->kuota;

            $jumlahDitempatkan = Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->count();

            if ($batasKuota < 1 || $jumlahDitempatkan >= $batasKuota) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'Kuota DUDI untuk periode ini sudah penuh.',
                ]);
            }

            $penempatan = Penempatan::create([
                'siswa_id' => $siswa->id,
                'periode_pkl_id' => $periodePkl->id,
                'dudi_id' => $dudi->id,
                'hari_kerja' => $hariKerja,
                'ditetapkan_oleh' => $request->user()->id,
                'status' => 'menunggu_persetujuan',
                'disetujui_pada' => null,
            ]);

            return $penempatan;
        });

        $penempatan->load(['siswa:id,nis,nama', 'dudi:id,nama_dudi', 'periodePkl:id,tahun_ajaran']);

        if (! $request->expectsJson()) {
            return back()->with('status', 'Penempatan ditetapkan dan menunggu konfirmasi kepala sekolah.');
        }

        return response()->json($penempatan, 201);
    }

    public function update(Request $request, PeriodePkl $periodePkl, Penempatan $penempatan): JsonResponse|RedirectResponse
    {
        if ($penempatan->periode_pkl_id !== $periodePkl->id) {
            abort(404);
        }

        $data = $request->validate([
            'dudi_id' => ['required', 'integer', 'exists:dudis,id'],
        ]);

        DB::transaction(function () use ($data, $penempatan, $periodePkl, $request): void {
            $lockedPlacement = Penempatan::query()->lockForUpdate()->findOrFail($penempatan->id);
            $dudi = Dudi::query()->whereKey($data['dudi_id'])->where('aktif', true)->firstOrFail();
            $kuota = DudiKuota::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->lockForUpdate()
                ->first();

            $batasKuota = $kuota?->kuota ?? $dudi->kuota;

            $jumlahDitempatkan = Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('id', '!=', $lockedPlacement->id)
                ->count();

            if ($batasKuota < 1 || $jumlahDitempatkan >= $batasKuota) {
                throw ValidationException::withMessages(['dudi_id' => 'Kuota mitra tujuan sudah penuh.']);
            }

            $lockedPlacement->update([
                'dudi_id' => $dudi->id,
                'ditetapkan_oleh' => $request->user()->id,
                'status' => 'menunggu_persetujuan',
                'disetujui_pada' => null,
            ]);
        });

        if (! $request->expectsJson()) {
            return back()->with('status', 'Pergantian mitra dikirim kembali untuk konfirmasi kepala sekolah.');
        }

        return response()->json($penempatan->refresh()->load(['siswa:id,nis,nama', 'dudi:id,nama_dudi']));
    }
}

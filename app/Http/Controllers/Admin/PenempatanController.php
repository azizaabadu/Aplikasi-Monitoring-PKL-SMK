<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\PilihanMitra;
use App\Models\Siswa;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenempatanController extends Controller
{
    public function manage(): View
    {
        $periodePkl = PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")
            ->latest('tanggal_mulai')
            ->first();
        $siswasBelumDitempatkan = $periodePkl
            ? Siswa::query()
                ->whereDoesntHave('penempatans', fn ($query) => $query
                    ->where('periode_pkl_id', $periodePkl->id)
                    ->where('status', '<>', 'ditolak'))
                ->with(['pilihanMitras' => fn ($query) => $query->where('periode_pkl_id', $periodePkl->id)->with('dudi')])
                ->orderBy('nama')
                ->get(['id', 'nis', 'nama', 'kelas', 'jurusan'])
            : collect();
        $siswas = $siswasBelumDitempatkan;
        $penempatans = $periodePkl
            ? Penempatan::query()
                ->where('periode_pkl_id', $periodePkl->id)
                ->with(['siswa.guru', 'siswa.pilihanMitras.dudi', 'dudi'])
                ->latest()
                ->get()
            : collect();
        $totalBelumDitempatkan = $periodePkl
            ? Siswa::query()->whereDoesntHave('penempatans', fn ($query) => $query
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', '<>', 'ditolak'))->count()
            : Siswa::query()->count();
        $penempatanMenunggu = $penempatans->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan'])->count();
        $penempatanDisetujui = $penempatans->where('status', 'disetujui')->count();
        $dudis = Dudi::query()->availableForPlacement()
            ->whereIn('id', DudiSekolah::query()->where('sekolah_id', app(TenantContext::class)->sekolahId())->where('status', 'aktif')->select('dudi_id'))
            ->orderBy('nama_dudi')->get(['id', 'nama_dudi']);
        $gurus = Guru::query()->orderBy('nama')->get(['id', 'nama', 'nip']);

        return view('admin.manajemen-siswa', compact(
            'periodePkl',
            'siswas',
            'siswasBelumDitempatkan',
            'penempatans',
            'totalBelumDitempatkan',
            'penempatanMenunggu',
            'penempatanDisetujui',
            'dudis',
            'gurus'
        ));
    }

    public function index(int $periodePklId): JsonResponse
    {
        $periodePkl = PeriodePkl::query()->findOrFail($periodePklId);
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

    public function store(Request $request, int $periodePklId): JsonResponse
    {
        $periodePkl = PeriodePkl::query()->findOrFail($periodePklId);
        if (! in_array($periodePkl->status, ['pengajuan', 'berjalan'], true)) {
            throw ValidationException::withMessages([
                'periode' => 'Penempatan hanya dapat dibuat saat periode berstatus pengajuan.',
            ]);
        }

        $data = $request->validate([
            'siswa_id' => ['required', 'integer', Rule::exists('siswas', 'id')->where('sekolah_id', app(TenantContext::class)->sekolahId())],
            'dudi_id' => ['required', 'integer', Rule::exists('dudi_sekolah', 'dudi_id')->where('sekolah_id', app(TenantContext::class)->sekolahId())->where('status', 'aktif')],
            'hari_kerja' => ['sometimes', 'array', 'min:1', 'max:7'],
            'hari_kerja.*' => ['required', 'integer', 'between:1,7', 'distinct'],
        ]);
        $hariKerja = $data['hari_kerja'] ?? [1, 2, 3, 4, 5];

        $penempatan = DB::transaction(function () use ($data, $hariKerja, $periodePkl, $request): Penempatan {
            $siswa = Siswa::query()->lockForUpdate()->findOrFail($data['siswa_id']);

            if (Penempatan::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', '<>', 'ditolak')
                ->exists()) {
                throw ValidationException::withMessages([
                    'siswa_id' => 'Siswa sudah memiliki penempatan pada periode ini.',
                ]);
            }

            $siswaMemilikiPilihan = PilihanMitra::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->exists();

            $pilihanTersedia = ! $siswaMemilikiPilihan || PilihanMitra::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('dudi_id', $data['dudi_id'])
                ->exists();

            if (! $pilihanTersedia) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'Siswa sudah memiliki pilihan mitra. Pilih salah satu mitra tersebut.',
                ]);
            }

            $dudi = Dudi::query()->availableForPlacement()
                ->whereIn('id', DudiSekolah::query()->where('sekolah_id', app(TenantContext::class)->sekolahId())->where('status', 'aktif')->select('dudi_id'))
                ->whereKey($data['dudi_id'])->first();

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

            $jumlahDitempatkan = Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', '<>', 'ditolak')
                ->count();

            if ($kuota !== null && $jumlahDitempatkan >= $kuota->kuota) {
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
                'status' => 'menunggu_dudi',
            ]);

            return $penempatan;
        });

        return response()->json($penempatan->load(['siswa:id,nis,nama', 'dudi:id,nama_dudi', 'periodePkl:id,tahun_ajaran']), 201);
    }

    public function assignGuru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'siswa_ids.*' => ['required', 'integer', 'distinct', Rule::exists('siswas', 'id')->where('sekolah_id', app(TenantContext::class)->sekolahId())],
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')->where('sekolah_id', app(TenantContext::class)->sekolahId())],
        ]);
        $updated = Siswa::query()->whereIn('id', $data['siswa_ids'])->update(['guru_id' => $data['guru_id']]);

        return to_route('admin.manajemen-siswa')->with('status', "Guru pembimbing diperbarui untuk {$updated} siswa.");
    }

    public function moveDudi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'siswa_ids.*' => ['required', 'integer', 'distinct', Rule::exists('siswas', 'id')->where('sekolah_id', app(TenantContext::class)->sekolahId())],
            'dudi_id' => ['required', 'integer', Rule::exists('dudi_sekolah', 'dudi_id')->where('sekolah_id', app(TenantContext::class)->sekolahId())->where('status', 'aktif')],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $dudi = Dudi::query()->availableForPlacement()
            ->whereIn('id', DudiSekolah::query()->where('sekolah_id', app(TenantContext::class)->sekolahId())->where('status', 'aktif')->select('dudi_id'))
            ->whereKey($data['dudi_id'])->first();
        if ($dudi === null) {
            throw ValidationException::withMessages(['dudi_id' => 'Pilih DUDI yang aktif.']);
        }
        $periode = PeriodePkl::query()->whereIn('status', ['berjalan', 'pengajuan'])->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")->latest('tanggal_mulai')->first();
        if ($periode === null) {
            throw ValidationException::withMessages(['periode' => 'Buat atau aktifkan periode PKL terlebih dahulu.']);
        }

        DB::transaction(function () use ($data, $dudi, $periode, $request): void {
            $siswas = Siswa::query()->whereIn('id', $data['siswa_ids'])->lockForUpdate()->get();
            $quota = DudiKuota::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periode->id)
                ->lockForUpdate()
                ->first();
            $currentPlacements = Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periode->id)
                ->where('status', '<>', 'ditolak')
                ->whereNotIn('siswa_id', $data['siswa_ids'])
                ->count();

            if ($quota !== null && $currentPlacements + $siswas->count() > $quota->kuota) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'Kuota DUDI untuk periode ini tidak cukup untuk semua siswa yang dipilih.',
                ]);
            }

            foreach ($siswas as $siswa) {
                Penempatan::query()->updateOrCreate(
                    ['siswa_id' => $siswa->id, 'periode_pkl_id' => $periode->id],
                    [
                        'dudi_id' => $dudi->id,
                        'ditetapkan_oleh' => $request->user()->id,
                        'status' => 'menunggu_persetujuan',
                        'disetujui_pada' => null,
                        'alasan_perubahan' => $data['alasan'],
                    ],
                );
            }
        });

        return to_route('admin.manajemen-siswa')->with('status', 'Perubahan DUDI diajukan untuk persetujuan kepala sekolah. Alasan perubahan tersimpan pada catatan penempatan.');
    }
}

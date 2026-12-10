<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\Guru;
use App\Models\Penempatan;
use App\Models\PenempatanHistory;
use App\Models\PeriodePkl;
use App\Models\PilihanMitra;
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
                ->with('guru:id,nama')
                ->orderBy('nama')
                ->get(['id', 'nis', 'nama', 'kelas', 'jurusan', 'guru_id'])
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
        $dudis = $periodePkl
            ? Dudi::query()
                ->availableForPlacement()
                ->with(['kuotas' => fn ($query) => $query->where('periode_pkl_id', $periodePkl->id)])
                ->withCount(['penempatans as jumlah_ditempatkan' => fn ($query) => $query
                    ->where('periode_pkl_id', $periodePkl->id)
                    ->where('status', '<>', 'ditolak')])
                ->orderBy('nama_dudi')
                ->get(['id', 'nama_dudi', 'jurusan'])
            : collect();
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

    public function store(Request $request, PeriodePkl $periodePkl): JsonResponse
    {
        if (! in_array($periodePkl->status, ['pengajuan', 'berjalan'], true)) {
            throw ValidationException::withMessages([
                'periode' => 'Penempatan hanya dapat dibuat pada periode pengajuan atau berjalan.',
            ]);
        }

        $data = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswas,id'],
            'dudi_id' => ['required', 'integer', 'exists:dudis,id'],
            'guru_id' => ['required', 'integer', 'exists:gurus,id'],
            'alasan' => ['nullable', 'string', 'min:5', 'max:1000'],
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

            $pilihanMitraIds = PilihanMitra::query()
                ->where('siswa_id', $siswa->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->pluck('dudi_id')
                ->map(static fn (mixed $dudiId): int => (int) $dudiId);

            if ($pilihanMitraIds->isNotEmpty()
                && ! $pilihanMitraIds->contains((int) $data['dudi_id'])
                && blank($data['alasan'] ?? null)) {
                throw ValidationException::withMessages([
                    'alasan' => 'Catat alasan jika penempatan final berbeda dari preferensi siswa.',
                ]);
            }

            $dudi = Dudi::query()->availableForPlacement()->whereKey($data['dudi_id'])->first();

            if ($dudi === null) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'DUDI tidak ditemukan atau sudah nonaktif.',
                ]);
            }

            if (! $this->supportsMajor($dudi, $siswa->jurusan)) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'DUDI ini belum menyatakan menerima jurusan siswa.',
                ]);
            }

            $kuota = DudiKuota::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->lockForUpdate()
                ->first();

            if ($kuota === null) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'Kuota DUDI belum diatur untuk periode ini.',
                ]);
            }

            $jumlahDitempatkan = Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', '<>', 'ditolak')
                ->count();

            if ($jumlahDitempatkan >= $kuota->kuota) {
                throw ValidationException::withMessages([
                    'dudi_id' => 'Kuota DUDI untuk periode ini sudah penuh.',
                ]);
            }

            $siswa->update(['guru_id' => $data['guru_id']]);

            $penempatan = Penempatan::create([
                'siswa_id' => $siswa->id,
                'periode_pkl_id' => $periodePkl->id,
                'dudi_id' => $dudi->id,
                'hari_kerja' => $hariKerja,
                'ditetapkan_oleh' => $request->user()->id,
                'status' => 'menunggu_dudi',
                'alasan_perubahan' => $pilihanMitraIds->isNotEmpty() && ! $pilihanMitraIds->contains($dudi->id)
                    ? ($data['alasan'] ?? null)
                    : null,
            ]);

            return $penempatan;
        });

        return response()->json($penempatan->load(['siswa:id,nis,nama', 'dudi:id,nama_dudi', 'periodePkl:id,tahun_ajaran']), 201);
    }

    public function assignGuru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'siswa_ids.*' => ['required', 'integer', 'distinct', 'exists:siswas,id'],
            'guru_id' => ['required', 'integer', 'exists:gurus,id'],
        ]);
        $updated = Siswa::query()->whereIn('id', $data['siswa_ids'])->update(['guru_id' => $data['guru_id']]);

        return to_route('admin.manajemen-siswa')->with('status', "Guru pembimbing diperbarui untuk {$updated} siswa.");
    }

    public function moveDudi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'siswa_ids.*' => ['required', 'integer', 'distinct', 'exists:siswas,id'],
            'dudi_id' => ['required', 'integer', 'exists:dudis,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $dudi = Dudi::query()->availableForPlacement()->whereKey($data['dudi_id'])->first();
        if ($dudi === null) {
            throw ValidationException::withMessages(['dudi_id' => 'Pilih DUDI yang aktif.']);
        }
        $periode = PeriodePkl::query()->whereIn('status', ['berjalan', 'pengajuan'])->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")->latest('tanggal_mulai')->first();
        if ($periode === null) {
            throw ValidationException::withMessages(['periode' => 'Buat atau aktifkan periode PKL terlebih dahulu.']);
        }

        DB::transaction(function () use ($data, $dudi, $periode, $request): void {
            $siswas = Siswa::query()->whereIn('id', $data['siswa_ids'])->lockForUpdate()->get();
            if ($siswas->contains(fn (Siswa $siswa): bool => $siswa->guru_id === null)) {
                throw ValidationException::withMessages(['siswa_ids' => 'Tetapkan guru pembimbing untuk seluruh siswa sebelum mengajukan penempatan.']);
            }
            if ($siswas->contains(fn (Siswa $siswa): bool => ! $this->supportsMajor($dudi, $siswa->jurusan))) {
                throw ValidationException::withMessages(['dudi_id' => 'DUDI tersebut tidak menerima satu atau lebih jurusan siswa yang dipilih.']);
            }

            $kuota = DudiKuota::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periode->id)
                ->lockForUpdate()
                ->first();
            if ($kuota === null) {
                throw ValidationException::withMessages(['dudi_id' => 'Kuota DUDI belum diatur untuk periode ini.']);
            }

            $jumlahDitempatkan = Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periode->id)
                ->where('status', '<>', 'ditolak')
                ->whereNotIn('siswa_id', $siswas->pluck('id'))
                ->count();
            if ($jumlahDitempatkan + $siswas->count() > $kuota->kuota) {
                throw ValidationException::withMessages(['dudi_id' => 'Kuota DUDI tidak cukup untuk seluruh siswa yang dipilih.']);
            }

            foreach ($siswas as $siswa) {
                $existingPenempatan = Penempatan::query()
                    ->where('siswa_id', $siswa->id)
                    ->where('periode_pkl_id', $periode->id)
                    ->first();
                $dudiSebelumId = $existingPenempatan?->dudi_id;
                $statusSebelum = $existingPenempatan?->status;
                $penempatan = Penempatan::query()->updateOrCreate(
                    ['siswa_id' => $siswa->id, 'periode_pkl_id' => $periode->id],
                    [
                        'dudi_id' => $dudi->id,
                        'ditetapkan_oleh' => $request->user()->id,
                        'status' => 'menunggu_dudi',
                        'disetujui_pada' => null,
                        'dudi_dikonfirmasi_pada' => null,
                        'catatan_penolakan' => null,
                        'alasan_perubahan' => $data['alasan'],
                    ]);
                $siswa->dudi_id = null;
                $siswa->save();

                PenempatanHistory::query()->create([
                    'penempatan_id' => $penempatan->id,
                    'user_id' => $request->user()->id,
                    'aksi' => $dudiSebelumId === null ? 'ditetapkan' : 'diubah',
                    'dudi_sebelum_id' => $dudiSebelumId,
                    'dudi_sesudah_id' => $dudi->id,
                    'status_sebelum' => $statusSebelum,
                    'status_sesudah' => 'menunggu_dudi',
                    'alasan' => $data['alasan'],
                ]);
            }
        });

        return to_route('admin.manajemen-siswa')->with('status', 'Perubahan DUDI diajukan untuk konfirmasi mitra sebelum persetujuan Kepala Sekolah. Alasan perubahan tersimpan pada catatan penempatan.');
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

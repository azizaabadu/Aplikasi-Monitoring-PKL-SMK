<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\KunjunganMonitoring;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PresensiController extends Controller
{
    public function foto(Request $request, Absensi $absensi): BinaryFileResponse
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless((int) $absensi->siswa()->value('guru_id') === (int) $guru->id, 403);
        abort_unless($absensi->foto_selifie !== null, 404);

        foreach (['local', 'public'] as $diskName) {
            if (Storage::disk($diskName)->exists($absensi->foto_selifie)) {
                $path = Storage::disk($diskName)->path($absensi->foto_selifie);

                abort_unless(is_file($path), 404);

                return response()->file($path, ['Content-Disposition' => 'inline']);
            }
        }

        abort(404);
    }

    public function index(Request $request): View
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $presensiSiswas = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with([
                'penempatans' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->latest('id')
                    ->limit(1)
                    ->with('dudi:id,nama_dudi'),
                'absensis' => fn ($query) => $query->whereDate('tanggal', today()),
                'penempatans' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                        ->where('status', 'berjalan')
                        ->whereDate('tanggal_mulai', '<=', today())
                        ->whereDate('tanggal_selesai', '>=', today()))
                    ->with('periodePkl'),
            ])
            ->orderBy('nama')
            ->paginate(9, ['*'], 'presensi_page')
            ->withQueryString();

        $siswas = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with([
                'dudi:id,nama_dudi',
                'penempatans' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->latest('id')
                    ->limit(1)
                    ->with('dudi:id,nama_dudi'),
            ])
            ->orderBy('nama')
            ->get(['id', 'guru_id', 'nama', 'dudi_id']);

        $kunjungans = KunjunganMonitoring::query()
            ->where('guru_id', $guru->id)
            ->with(['siswa:id,nama,kelas,jurusan', 'dudi:id,nama_dudi'])
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'kunjungan_page')
            ->withQueryString();

        return view('guru.presensi', compact('guru', 'siswas', 'presensiSiswas', 'kunjungans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $validated = $request->validate([
            'siswa_id' => [
                'required',
                'integer',
                Rule::exists('siswas', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('guru_id', $guru->id),
            ],
            'tanggal' => ['required', 'date'],
            'kondisi_siswa' => ['required', 'string', 'min:5', 'max:3000'],
            'kondisi_tempat' => ['required', 'string', 'min:5', 'max:3000'],
            'tindak_lanjut' => ['required', 'string', 'min:5', 'max:3000'],
            'internal' => ['nullable', 'boolean'],
        ], [
            'siswa_id.exists' => 'Pilih siswa bimbingan yang terhubung dengan akun guru Anda.',
            'kondisi_siswa.required' => 'Kondisi siswa saat kunjungan wajib diisi.',
            'kondisi_tempat.required' => 'Kondisi tempat kerja wajib diisi.',
            'tindak_lanjut.required' => 'Rencana tindak lanjut wajib diisi.',
        ]);

        $siswa = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with(['penempatans' => fn ($query) => $query->where('status', 'disetujui')->latest('id')->limit(1)])
            ->findOrFail($validated['siswa_id']);

        KunjunganMonitoring::query()->create([
            'guru_id' => $guru->id,
            'siswa_id' => $siswa->id,
            'dudi_id' => $siswa->penempatans->first()?->dudi_id,
            'tanggal' => $validated['tanggal'],
            'kondisi_siswa' => $validated['kondisi_siswa'],
            'kondisi_tempat' => $validated['kondisi_tempat'],
            'tindak_lanjut' => $validated['tindak_lanjut'],
            'internal' => (bool) ($validated['internal'] ?? false),
        ]);

        return to_route('guru.presensi')->with('status', 'Catatan kunjungan berhasil disimpan.');
    }
}

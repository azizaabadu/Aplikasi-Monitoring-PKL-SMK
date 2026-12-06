<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pemberitahuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PemberitahuanController extends Controller
{
    private const TARGETS = ['siswa', 'guru', 'pembimbing_dudi', 'orang_tua', 'kepala_sekolah'];

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'isi' => ['required', 'string', 'min:5', 'max:5000'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'target_peran' => ['nullable', Rule::in(self::TARGETS)],
        ]);
        Pemberitahuan::query()->create($data + [
            'created_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        return to_route('admin.dashboard')->with('status', 'Pemberitahuan berhasil dikirim ke dashboard penerima.');
    }

    public function destroy(Pemberitahuan $pemberitahuan): RedirectResponse
    {
        $pemberitahuan->delete();

        return to_route('admin.dashboard')->with('status', 'Pemberitahuan berhasil dihapus.');
    }
}

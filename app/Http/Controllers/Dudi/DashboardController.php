<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\Jurnal;
use App\Models\Penilaian;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        $dudi = $request->user()->dudi;
        $siswas = $dudi?->siswas()->with('user')->orderBy('nama')->get() ?? collect();
        $logbooks = $dudi
            ? Jurnal::query()->whereHas('siswa', fn ($query) => $query->where('dudi_id', $dudi->id))
                ->where('is_draft', false)->where('status', 'Pending')->with('siswa.user')
                ->latest('tanggal')->take(5)->get()
            : collect();
        $pendingCount = $dudi
            ? Jurnal::query()->whereHas('siswa', fn ($query) => $query->where('dudi_id', $dudi->id))
                ->where('is_draft', false)->where('status', 'Pending')->count()
            : 0;
        $assessedCount = $dudi
            ? Siswa::query()->where('dudi_id', $dudi->id)
                ->whereHas('penilaians', fn ($query) => $query->where('penilai', 'Industri'))->count()
            : 0;
        $attendanceToday = $dudi
            ? Siswa::query()->where('dudi_id', $dudi->id)
                ->whereHas('absensis', fn ($query) => $query->whereDate('tanggal', today())->where('status', 'Hadir'))->count()
            : 0;
        $feedbackCount = $dudi?->feedback()->where('status', 'baru')->count() ?? 0;

        return view('dudi.dashboard', compact(
            'dudi',
            'siswas',
            'logbooks',
            'pendingCount',
            'assessedCount',
            'attendanceToday',
            'feedbackCount'
        ));
    }

    public function logbook(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $status = $request->query('status', 'Pending');
        $logbooks = Jurnal::query()
            ->whereHas('siswa', fn ($query) => $query->where('dudi_id', $dudi->id))
            ->where('is_draft', false)
            ->when(in_array($status, ['Pending', 'Disetujui', 'Ditolak'], true), fn ($query) => $query->where('status', $status))
            ->with('siswa.user')->latest('tanggal')->paginate(10)->withQueryString();

        return view('dudi.logbook', compact('dudi', 'logbooks', 'status'));
    }

    public function feedback(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $feedbacks = $dudi->feedback()->with('siswa.user')->latest()->paginate(10);
        $siswas = $dudi->siswas()->with('user')->orderBy('nama')->get();

        return view('dudi.feedback', compact('dudi', 'feedbacks', 'siswas'));
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $data = $request->validate([
            'siswa_id' => ['required', Rule::exists('siswas', 'id')->where('dudi_id', $dudi->id)],
            'kategori' => ['required', Rule::in(['Apresiasi', 'Kendala', 'Pelanggaran'])],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $dudi->feedback()->create($data);

        return to_route('dudi.feedback')->with('status', 'Umpan balik berhasil disimpan.');
    }

    public function penilaian(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $siswas = $dudi->siswas()->with(['user', 'penilaians' => fn ($query) => $query->where('penilai', 'Industri')])
            ->orderBy('nama')->paginate(15);

        return view('dudi.penilaian', compact('dudi', 'siswas'));
    }

    public function pengaturan(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);

        return view('dudi.pengaturan', ['dudi' => $dudi, 'user' => $request->user()]);
    }

    public function updatePengaturan(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nama_dudi' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'pimpinan' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
        ]);

        $request->user()->update(['name' => $data['name']]);
        $dudi->update(collect($data)->except('name')->all());

        return to_route('dudi.pengaturan')->with('status', 'Profil DUDI berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return to_route('dudi.pengaturan')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function storePenilaian(Request $request, Siswa $siswa): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        if ((int) $siswa->dudi_id !== (int) $dudi->id) {
            abort(403, 'Akses ditolak! Anda hanya dapat menilai siswa yang magang di mitra Anda.');
        }

        $data = $request->validate([
            'nilai_teknis' => ['required', 'numeric', 'between:0,100'],
            'nilai_non_teknis' => ['required', 'numeric', 'between:0,100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'nilai_teknis.required' => 'Nilai kompetensi teknis wajib diisi.',
            'nilai_non_teknis.required' => 'Nilai sikap/etika kerja wajib diisi.',
        ]);

        Penilaian::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'penilai' => 'Industri',
            ],
            [
                'nilai_teknis' => (int) round($data['nilai_teknis']),
                'nilai_non_teknis' => (int) round($data['nilai_non_teknis']),
                'catatan' => $data['catatan'] ?? null,
            ]
        );

        return back()->with('status', 'Penilaian lapangan untuk siswa ' . $siswa->nama . ' berhasil disimpan.');
    }

    public function approveLogbook(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $jurnal->loadMissing('siswa');

        if (! $jurnal->siswa || (int) $jurnal->siswa->dudi_id !== (int) $dudi->id) {
            abort(403, 'Akses ditolak! Anda hanya berhak mengesahkan logbook siswa magang di mitra perusahaan Anda.');
        }

        abort_unless($jurnal->status === 'Pending' && ! $jurnal->is_draft, 409);

        $catatan = $request->filled('catatan')
            ? $request->input('catatan')
            : ($request->filled('catatan_pembimbing') ? $request->input('catatan_pembimbing') : null);

        $jurnal->update([
            'status' => 'Disetujui',
            'catatan_pembimbing' => $catatan,
        ]);

        return back()->with('status', 'Logbook atas nama ' . $jurnal->siswa->nama . ' berhasil disahkan.');
    }

    public function requestLogbookRevision(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $jurnal->loadMissing('siswa');

        if (! $jurnal->siswa || (int) $jurnal->siswa->dudi_id !== (int) $dudi->id) {
            abort(403, 'Akses ditolak! Anda hanya berhak memeriksa logbook siswa magang di mitra perusahaan Anda.');
        }

        abort_unless($jurnal->status === 'Pending' && ! $jurnal->is_draft, 409);

        $data = $request->validate([
            'catatan' => ['required_without:catatan_pembimbing', 'nullable', 'string', 'min:5', 'max:2000'],
            'catatan_pembimbing' => ['required_without:catatan', 'nullable', 'string', 'min:5', 'max:2000'],
        ], [
            'catatan.required_without' => 'Catatan revisi wajib diisi agar siswa mengetahui bagian yang perlu diperbaiki.',
            'catatan_pembimbing.required_without' => 'Catatan revisi wajib diisi agar siswa mengetahui bagian yang perlu diperbaiki.',
            'catatan.min' => 'Catatan revisi minimal 5 karakter.',
            'catatan_pembimbing.min' => 'Catatan revisi minimal 5 karakter.',
        ]);

        $catatan = $data['catatan'] ?? $data['catatan_pembimbing'];

        $jurnal->update([
            'status' => 'Ditolak',
            'catatan_pembimbing' => $catatan,
        ]);

        return back()->with('status', 'Catatan revisi logbook berhasil dikirim ke siswa.');
    }

    private function dudiOrFail(Request $request): Dudi
    {
        $dudi = $request->user()->dudi()->first();

        if (! $dudi) {
            abort(403, 'Profil mitra DUDI tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        return $dudi;
    }
}
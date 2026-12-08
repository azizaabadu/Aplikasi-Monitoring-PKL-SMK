<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\DudiFeedback;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Penilaian;
use App\Models\SertifikatDudi;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Guru Pembimbing (PRD 5.8)
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $guru = Guru::query()->where('user_id', $user->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        $today = today()->toDateString();
        $siswas = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with([
                'dudi:id,nama_dudi,alamat',
                'absensis' => fn ($query) => $query->whereDate('tanggal', $today),
                'jurnals' => fn ($query) => $query->whereDate('tanggal', $today)->latest(),
                'penempatans.periodePkl',
            ])
            ->orderBy('nama')
            ->get();

        $expectedToday = $siswas->filter(function (Siswa $siswa): bool {
            $penempatanAktif = $siswa->penempatans->first(
                fn ($penempatan): bool => $penempatan->status === 'disetujui' && $penempatan->periodePkl?->status === 'berjalan',
            );
            $periodePkl = $penempatanAktif?->periodePkl;

            return $periodePkl !== null
                && $periodePkl->tanggal_mulai->lte(today())
                && $periodePkl->tanggal_selesai->gte(today())
                && in_array(now()->dayOfWeekIso, $penempatanAktif->hari_kerja ?? [1, 2, 3, 4, 5], true);
        });

        $hadirToday = $expectedToday->filter(
            fn (Siswa $siswa): bool => $siswa->absensis->contains('status', 'Hadir'),
        )->count();
        $pendingJournals = Jurnal::query()
            ->whereIn('siswa_id', $siswas->modelKeys())
            ->where('is_draft', false)
            ->where('status', 'Pending')
            ->count();
        $needsAttention = Absensi::query()
            ->whereIn('siswa_id', $siswas->modelKeys())
            ->whereDate('tanggal', $today)
            ->where(function ($query): void {
                $query->whereIn('status', ['Izin', 'Sakit', 'Alfa'])
                    ->orWhereIn('kondisi', ['kurang_sehat', 'ada_kendala']);
            })
            ->with(['siswa:id,nama,nis,dudi_id', 'siswa.dudi:id,nama_dudi'])
            ->latest('updated_at')
            ->take(5)
            ->get();
        $dudiFeedbackQuery = DudiFeedback::query()
            ->whereHas('siswa', fn ($query) => $query->where('guru_id', $guru->id));
        $newDudiFeedbackCount = (clone $dudiFeedbackQuery)->where('status', 'baru')->count();
        $dudiFeedbacks = (clone $dudiFeedbackQuery)
            ->with(['siswa:id,nama,kelas,jurusan,dudi_id', 'dudi:id,nama_dudi'])
            ->latest()
            ->take(5)
            ->get();

        return view('guru.dashboard', [
            'siswas' => $siswas,
            'totalSiswa' => $siswas->count(),
            'expectedToday' => $expectedToday->count(),
            'hadirToday' => $hadirToday,
            'belumAbsen' => max(0, $expectedToday->count() - $hadirToday),
            'pendingJournals' => $pendingJournals,
            'needsAttention' => $needsAttention,
            'newDudiFeedbackCount' => $newDudiFeedbackCount,
            'dudiFeedbacks' => $dudiFeedbacks,
        ]);
    }

    public function siswaDudi(Request $request): View
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $siswas = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with('dudi:id,nama_dudi,alamat,kontak')
            ->orderBy('nama')
            ->get();
        $feedbackQuery = DudiFeedback::query()
            ->whereHas('siswa', fn ($query) => $query->where('guru_id', $guru->id));
        $newFeedbackCount = (clone $feedbackQuery)->where('status', 'baru')->count();
        $feedbacks = (clone $feedbackQuery)
            ->with(['siswa:id,nama,kelas,jurusan,dudi_id', 'dudi:id,nama_dudi'])
            ->latest()
            ->paginate(10);

        return view('guru.siswa-dudi', compact('guru', 'siswas', 'feedbacks', 'newFeedbackCount'));
    }

    public function markDudiFeedbackRead(Request $request, DudiFeedback $feedback): RedirectResponse
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->first();

        if (! $guru || (int) $feedback->siswa?->guru_id !== (int) $guru->id) {
            abort(403, 'Umpan balik ini bukan untuk siswa bimbingan Anda.');
        }

        if ($feedback->status === 'baru') {
            $feedback->update(['status' => 'dibaca']);
        }

        return to_route('guru.siswa-dudi')->with('status', 'Umpan balik DUDI ditandai sudah dibaca.');
    }

    /**
     * Tinjau Logbook Siswa Bimbingan (PRD L4)
     */
    public function logbook(Request $request): View
    {
        $user = $request->user();
        $guru = Guru::query()->where('user_id', $user->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $siswas = Siswa::query()->where('guru_id', $guru->id)->get();
        $siswaIds = $siswas->pluck('id');

        // Batasan server: hanya mengambil logbook siswa bimbingan guru ini
        $logbooks = Jurnal::query()
            ->whereIn('siswa_id', $siswaIds)
            ->where('is_draft', false)
            ->with(['siswa.dudi'])
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->get();

        return view('guru.logbook', compact('guru', 'logbooks', 'siswas'));
    }

    /**
     * Berikan Komentar Pembinaan pada Logbook Siswa (PRD L4)
     */
    public function komentarLogbook(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $user = $request->user();
        $guru = Guru::query()->where('user_id', $user->id)->first();

        // Batasan server: guru hanya boleh mengomentari logbook siswa bimbingannya
        if (! $guru || $jurnal->siswa->guru_id !== $guru->id) {
            abort(403, 'Akses ditolak! Anda hanya berhak memberikan catatan pembinaan pada siswa bimbingan Anda.');
        }

        $validated = $request->validate([
            'komentar_guru' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'komentar_guru.required' => 'Tulis komentar pembinaan sebelum mengirim.',
            'komentar_guru.min' => 'Komentar pembinaan minimal 3 karakter.',
        ]);

        $jurnal->catatan_guru = $validated['komentar_guru'];
        $jurnal->save();

        return back()->with('status', 'Komentar pembinaan untuk logbook '.$jurnal->siswa->nama.' berhasil disimpan.');
    }

    /**
     * Halaman Penilaian Siswa Bimbingan (PRD N3, N4)
     */
    public function penilaian(Request $request): View
    {
        $user = $request->user();
        $guru = Guru::query()->where('user_id', $user->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        // Ambil siswa bimbingan beserta riwayat penilaian DUDI dan Guru
        $siswas = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with([
                'dudi',
                'penilaians',
                'penempatans' => fn ($query) => $query->where('status', 'disetujui')->orderByDesc('id'),
            ])
            ->get();
        $siswas->each(function (Siswa $siswa): void {
            $periodId = $siswa->penempatans->first()?->periode_pkl_id;
            $siswa->setRelation(
                'penilaians',
                $siswa->penilaians->where('periode_pkl_id', $periodId)->values()
            );
        });

        $sertifikats = SertifikatDudi::query()
            ->whereHas('siswa', fn ($query) => $query->where('guru_id', $guru->id))
            ->with(['siswa:id,nama,nis', 'dudi:id,nama_dudi'])
            ->latest()
            ->paginate(6, ['*'], 'sertifikat_page');

        return view('guru.penilaian', compact('guru', 'siswas', 'sertifikats'));
    }

    /**
     * Simpan Nilai Guru Pembimbing (PRD N3, N4)
     */
    public function storePenilaian(Request $request, Siswa $siswa): RedirectResponse
    {
        $user = $request->user();
        $guru = Guru::query()->where('user_id', $user->id)->first();

        // Batasan server: guru hanya boleh menilai siswa bimbingannya
        if (! $guru || $siswa->guru_id !== $guru->id) {
            abort(403, 'Akses ditolak! Anda hanya berhak memberikan penilaian pada siswa bimbingan Anda.');
        }

        $validated = $request->validate([
            'periode_pkl_id' => [
                'nullable',
                'integer',
                Rule::exists('penempatans', 'periode_pkl_id')
                    ->where('siswa_id', $siswa->id)
                    ->where('status', 'disetujui'),
            ],
            'nilai_teknis' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_non_teknis' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nilai_teknis.required' => 'Nilai aspek laporan/teknis wajib diisi.',
            'nilai_non_teknis.required' => 'Nilai aspek bimbingan wajib diisi.',
        ]);
        $periodId = isset($validated['periode_pkl_id'])
            ? (int) $validated['periode_pkl_id']
            : $siswa->penempatans()->where('status', 'disetujui')->latest('id')->value('periode_pkl_id');

        Penilaian::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'penilai' => 'Guru',
                'periode_pkl_id' => $periodId,
            ],
            [
                'nilai_teknis' => round($validated['nilai_teknis']),
                'nilai_non_teknis' => round($validated['nilai_non_teknis']),
                'catatan' => $validated['catatan'] ?? null,
            ]
        );

        return back()->with('status', 'Penilaian untuk siswa '.$siswa->nama.' berhasil disimpan.');
    }

    public function feedback(Request $request): View
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $feedbacks = DudiFeedback::query()
            ->where(function ($query) use ($guru): void {
                $query->whereHas('siswa', fn ($studentQuery) => $studentQuery->where('guru_id', $guru->id))
                    ->orWhere(fn ($generalFeedbackQuery) => $generalFeedbackQuery
                        ->where('kategori', 'Masukan untuk sekolah')
                        ->whereNull('siswa_id'));
            })
            ->with(['siswa.user', 'dudi', 'penulis'])
            ->latest()
            ->paginate(15);

        return view('guru.feedback', compact('guru', 'feedbacks'));
    }

    public function updateFeedback(Request $request, DudiFeedback $dudiFeedback): RedirectResponse
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->first();

        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['dibaca', 'sedang ditindaklanjuti', 'selesai'])],
            'catatan_tindak_lanjut' => ['required_if:status,selesai', 'nullable', 'string', 'min:5', 'max:3000'],
        ], [
            'catatan_tindak_lanjut.required_if' => 'Catatan wajib diisi saat umpan balik ditandai selesai.',
            'catatan_tindak_lanjut.min' => 'Catatan tindak lanjut minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($data, $dudiFeedback, $guru, $request): void {
            $feedback = DudiFeedback::query()->lockForUpdate()->findOrFail($dudiFeedback->id);
            $feedback->loadMissing('siswa');
            $isGeneralSchoolFeedback = $feedback->kategori === 'Masukan untuk sekolah'
                && $feedback->siswa_id === null;

            abort_unless($isGeneralSchoolFeedback || $feedback->siswa?->guru_id === $guru->id, 403);

            if ($feedback->kategori === 'Apresiasi') {
                abort_unless($feedback->status === 'baru' && $data['status'] === 'dibaca', 409);
            } elseif (in_array($feedback->kategori, ['Saran perbaikan', 'Pelanggaran'], true)) {
                $validTransition = ($feedback->status === 'baru' && $data['status'] === 'sedang ditindaklanjuti')
                    || ($feedback->status === 'sedang ditindaklanjuti' && $data['status'] === 'selesai');
                abort_unless($validTransition, 409);
            } elseif ($feedback->kategori === 'Masukan untuk sekolah') {
                abort_unless(
                    $feedback->siswa_id === null
                        && $feedback->status === 'baru'
                        && $data['status'] === 'dibaca',
                    409
                );
            } else {
                abort(403);
            }

            if ($data['status'] === 'selesai' && blank($data['catatan_tindak_lanjut'] ?? null)) {
                throw ValidationException::withMessages([
                    'catatan_tindak_lanjut' => 'Catatan wajib diisi saat umpan balik ditandai selesai.',
                ]);
            }

            $feedback->update([
                'status' => $data['status'],
                'catatan_tindak_lanjut' => $data['catatan_tindak_lanjut'] ?? $feedback->catatan_tindak_lanjut,
                'ditindaklanjuti_oleh' => $request->user()->id,
            ]);
        });

        return back()->with('status', 'Status tindak lanjut umpan balik berhasil diperbarui.');
    }
}

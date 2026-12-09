<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\Jurusan;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Eksekutif Kepala Sekolah (PRD Bagian 5.8, K2, U2)
     */
    public function dashboard(Request $request): View
    {
        $periodeAktif = PeriodePkl::query()
            ->where('status', 'berjalan')
            ->orderByDesc('tanggal_mulai')
            ->first() ?? PeriodePkl::first();

        $totalSiswa = Siswa::count();
        $totalPenempatan = Penempatan::count();
        $penempatanDisetujui = Penempatan::where('status', 'disetujui')->count();
        $penempatanMenunggu = Penempatan::where('status', 'menunggu_persetujuan')->count();
        $siswaBelumPenempatan = max(0, $totalSiswa - $totalPenempatan);

        $totalDudi = Dudi::where('aktif', true)->count();

        $kuotaPeriodeMap = $periodeAktif
            ? DB::table('dudi_kuotas')
                ->where('periode_pkl_id', $periodeAktif->id)
                ->pluck('kuota', 'dudi_id')
            : collect();

        $totalKuotaDudi = (int) Dudi::where('aktif', true)
            ->get(['id', 'kuota'])
            ->sum(fn ($dudi) => (int) ($kuotaPeriodeMap[$dudi->id] ?? $dudi->kuota));

        $kuotaTerisi = Penempatan::whereIn('status', ['disetujui', 'menunggu_persetujuan', 'menunggu_dudi'])->count();

        // Rekapitulasi Presensi Hari Ini (PRD K1)
        $today = now()->toDateString();
        $todayAbsensis = Absensi::where('tanggal', $today)->get();
        $hadirToday = $todayAbsensis->where('status', 'Hadir')->count();
        $izinToday = $todayAbsensis->where('status', 'Izin')->count();
        $sakitToday = $todayAbsensis->where('status', 'Sakit')->count();

        // Siswa yang melaporkan kendala atau kurang sehat hari ini (PRD K1 monitoring)
        $kendalaToday = Absensi::with(['siswa.dudi', 'siswa.guru'])
            ->where('tanggal', $today)
            ->whereIn('kondisi', ['kurang_sehat', 'ada_kendala'])
            ->get();

        // Kepatuhan Jurnal/Logbook Hari Ini (tabel `jurnals`)
        $logbookTerisiHariIni = (int) DB::table('jurnals')
            ->whereDate('tanggal', $today)
            ->where('is_draft', 0)
            ->distinct()
            ->count('siswa_id');

        $kepatuhanLogbookPersen = $penempatanDisetujui > 0
            ? min(100, (int) round(($logbookTerisiHariIni / $penempatanDisetujui) * 100))
            : 0;

        // Rekap Pelanggaran per Tingkat & Pelanggaran Baru (tabel `dudi_feedback`)
        $pelanggaranList = DudiFeedback::query()
            ->with(['siswa.dudi', 'dudi'])
            ->whereRaw('LOWER(kategori) = ?', ['pelanggaran'])
            ->latest()
            ->get();

        $pelanggaranRingan = $pelanggaranList->filter(fn ($item) => strtolower((string) $item->tingkat) === 'ringan')->count();
        $pelanggaranSedang = $pelanggaranList->filter(fn ($item) => strtolower((string) $item->tingkat) === 'sedang')->count();
        $pelanggaranBerat = $pelanggaranList->filter(fn ($item) => strtolower((string) $item->tingkat) === 'berat')->count();
        $pelanggaranBaruCount = $pelanggaranList->filter(fn ($item) => strtolower((string) $item->status) === 'baru')->count();

        // Daftar Siswa Butuh Perhatian Khusus (PRD K2 & U2)
        $siswaPerluPerhatian = collect();

        foreach ($kendalaToday as $absen) {
            $siswaPerluPerhatian->push([
                'nama' => $absen->siswa->nama ?? 'Siswa',
                'label' => $absen->kondisi === 'ada_kendala' ? 'Ada Kendala' : 'Kurang Sehat',
                'mitra' => $absen->siswa->dudi->nama_dudi ?? 'Mitra PKL',
                'catatan' => $absen->catatan ?: 'Dilaporkan pada presensi hari ini',
            ]);
        }

        foreach ($pelanggaranList->filter(fn ($item) => strtolower((string) $item->tingkat) === 'berat') as $langgar) {
            $siswaPerluPerhatian->push([
                'nama' => $langgar->siswa->nama ?? 'Siswa',
                'label' => 'Pelanggaran Berat',
                'mitra' => $langgar->dudi->nama_dudi ?? ($langgar->siswa->dudi->nama_dudi ?? 'Mitra PKL'),
                'catatan' => Str::limit($langgar->deskripsi ?: $langgar->judul, 70),
            ]);
        }

        // Rekap per jurusan
        $jurusanList = Jurusan::all();
        $rekapJurusan = [];
        foreach ($jurusanList as $jur) {
            $countSiswaJur = Siswa::where('jurusan', $jur->nama_jurusan)->count();
            $countPlacedJur = Siswa::where('jurusan', $jur->nama_jurusan)->has('penempatans')->count();
            $rekapJurusan[] = [
                'nama' => $jur->nama_jurusan,
                'total_siswa' => $countSiswaJur,
                'ditempatkan' => $countPlacedJur,
                'persen' => $countSiswaJur > 0 ? round(($countPlacedJur / $countSiswaJur) * 100, 1) : 0,
            ];
        }

        // 5 Penempatan Terbaru
        $recentPenempatans = Penempatan::with(['siswa', 'dudi'])
            ->latest()
            ->take(5)
            ->get();

        return view('kepsek.dashboard', compact(
            'periodeAktif',
            'totalSiswa',
            'totalPenempatan',
            'penempatanDisetujui',
            'penempatanMenunggu',
            'siswaBelumPenempatan',
            'totalDudi',
            'totalKuotaDudi',
            'kuotaTerisi',
            'todayAbsensis',
            'hadirToday',
            'izinToday',
            'sakitToday',
            'kendalaToday',
            'logbookTerisiHariIni',
            'kepatuhanLogbookPersen',
            'pelanggaranRingan',
            'pelanggaranSedang',
            'pelanggaranBerat',
            'pelanggaranBaruCount',
            'siswaPerluPerhatian',
            'rekapJurusan',
            'recentPenempatans'
        ));
    }

    /**
     * Halaman Persetujuan Penempatan Siswa (PRD T6)
     */
    public function penempatan(Request $request): View
    {
        $jurusanFilter = $request->query('jurusan');
        $statusFilter = $request->query('status');

        $query = Penempatan::with(['siswa.guru', 'dudi', 'periodePkl']);

        if ($jurusanFilter) {
            $query->whereHas('siswa', fn ($q) => $q->where('jurusan', $jurusanFilter));
        }

        if ($statusFilter && in_array($statusFilter, ['disetujui', 'menunggu_persetujuan', 'menunggu_dudi'], true)) {
            $query->where('status', $statusFilter);
        }

        $penempatans = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Penempatan::count(),
            'disetujui' => Penempatan::where('status', 'disetujui')->count(),
            'menunggu' => Penempatan::where('status', 'menunggu_persetujuan')->count(),
        ];

        $jurusanList = Jurusan::pluck('nama_jurusan');

        return view('kepsek.penempatan', compact('penempatans', 'stats', 'jurusanList', 'jurusanFilter', 'statusFilter'));
    }

    /**
     * Aksi Pengesahan / Persetujuan Penempatan oleh Kepala Sekolah (PRD T6)
     */
    public function setujuiPenempatan(Request $request): RedirectResponse
    {
        $penempatanId = $request->input('penempatan_id');
        $action = $request->input('action');

        if ($action === 'all') {
            $penempatansMenunggu = Penempatan::query()
                ->with('siswa:id,guru_id')
                ->where('status', 'menunggu_persetujuan')
                ->get();

            if ($penempatansMenunggu->contains(fn (Penempatan $penempatan): bool => $penempatan->siswa?->guru_id === null)) {
                return back()->with('error', 'Tetapkan guru pembimbing untuk setiap siswa sebelum mengesahkan seluruh penempatan.');
            }

            DB::transaction(function () use ($penempatansMenunggu): void {
                foreach ($penempatansMenunggu as $penempatan) {
                    $penempatan->update([
                        'status' => 'disetujui',
                        'disetujui_pada' => now(),
                    ]);
                    $penempatan->siswa?->update(['dudi_id' => $penempatan->dudi_id]);
                }
            });

            return back()->with('status', 'Seluruh daftar akhir penempatan siswa PKL berhasil disahkan oleh Kepala Sekolah.');
        }

        if ($penempatanId) {
            $penempatan = Penempatan::with('siswa:id,guru_id')->findOrFail($penempatanId);

            abort_unless($penempatan->status === 'menunggu_persetujuan', 409);

            if ($penempatan->siswa?->guru_id === null) {
                return back()->with('error', 'Tetapkan guru pembimbing untuk siswa ini sebelum mengesahkan penempatan.');
            }

            DB::transaction(function () use ($penempatan): void {
                $penempatan->update([
                    'status' => 'disetujui',
                    'disetujui_pada' => now(),
                ]);
                $penempatan->siswa?->update(['dudi_id' => $penempatan->dudi_id]);
            });

            return back()->with('status', "Penempatan siswa {$penempatan->siswa?->nama} di {$penempatan->dudi?->nama_dudi} berhasil disahkan.");
        }

        return back()->with('error', 'Pilih penempatan yang ingin disahkan.');
    }

    /**
     * Monitoring Presensi & Kendala Harian Sekolah (PRD K1)
     */
    public function monitoring(Request $request): View
    {
        $today = now()->toDateString();
        $absensis = Absensi::with(['siswa.dudi', 'siswa.guru'])
            ->where('tanggal', $today)
            ->latest('jam_masuk')
            ->paginate(15);

        $kendalaList = Absensi::with(['siswa.dudi', 'siswa.guru'])
            ->where('tanggal', $today)
            ->whereIn('kondisi', ['kurang_sehat', 'ada_kendala'])
            ->get();

        $stats = [
            'total_absen' => Absensi::where('tanggal', $today)->count(),
            'hadir' => Absensi::where('tanggal', $today)->where('status', 'Hadir')->count(),
            'izin' => Absensi::where('tanggal', $today)->where('status', 'Izin')->count(),
            'sakit' => Absensi::where('tanggal', $today)->where('status', 'Sakit')->count(),
            'kendala' => $kendalaList->count(),
        ];

        return view('kepsek.monitoring', compact('absensis', 'kendalaList', 'stats'));
    }

    public function feedback(): View
    {
        $feedbacks = DudiFeedback::query()
            ->with(['siswa.user', 'dudi', 'penulis', 'penindaklanjut'])
            ->latest()
            ->paginate(20);

        return view('kepsek.feedback', compact('feedbacks'));
    }

    public function markSchoolFeedbackRead(Request $request, DudiFeedback $dudiFeedback): RedirectResponse
    {
        abort_unless($dudiFeedback->kategori === 'Masukan untuk sekolah' && $dudiFeedback->siswa_id === null, 403);
        abort_unless($dudiFeedback->status === 'baru', 409);

        DB::transaction(function () use ($dudiFeedback, $request): void {
            $feedback = DudiFeedback::query()->lockForUpdate()->findOrFail($dudiFeedback->id);
            abort_unless($feedback->kategori === 'Masukan untuk sekolah' && $feedback->siswa_id === null, 403);
            abort_unless($feedback->status === 'baru', 409);

            $feedback->update([
                'status' => 'dibaca',
                'ditindaklanjuti_oleh' => $request->user()->id,
            ]);
        });

        return back()->with('status', 'Masukan umum DUDI ditandai sudah dibaca.');
    }

    /**
     * Rekapitulasi Nilai PKL Siswa (PRD N6)
     */
    public function penilaian(Request $request): View
    {
        $jurusanFilter = $request->query('jurusan');

        $query = Siswa::with(['dudi', 'guru']);

        if ($jurusanFilter) {
            $query->where('jurusan', $jurusanFilter);
        }

        $siswas = $query->paginate(15)->withQueryString();
        $jurusanList = Jurusan::pluck('nama_jurusan');

        return view('kepsek.penilaian', compact('siswas', 'jurusanList', 'jurusanFilter'));
    }

    /**
     * Direktori Mitra DUDI & Daya Tampung (PRD 5.1)
     */
    public function mitra(Request $request): View
    {
        $dudis = Dudi::withCount('siswas')
            ->orderBy('nama_dudi')
            ->paginate(12);

        $stats = [
            'total_mitra' => Dudi::count(),
            'mitra_aktif' => Dudi::where('aktif', true)->count(),
            'total_daya_tampung' => Dudi::where('aktif', true)->sum('kuota'),
            'total_terisi' => Penempatan::count(),
        ];

        return view('kepsek.mitra', compact('dudis', 'stats'));
    }

    /**
     * Pengaturan Profil Kepala Sekolah
     */
    public function pengaturan(Request $request): View
    {
        $user = $request->user();

        return view('kepsek.pengaturan', compact('user'));
    }

    /**
     * Update Password Kepala Sekolah
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
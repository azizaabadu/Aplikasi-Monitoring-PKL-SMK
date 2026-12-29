<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Support\PenilaianFinalCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request, PenilaianFinalCalculator $calculator): View
    {
        $siswa = $request->user()->siswa()->first();
        $penempatan = $siswa ? $this->approvedPlacement($siswa) : null;
        $periodePkl = $penempatan?->periodePkl;
        $approvedLogbooksCount = $siswa && $periodePkl
            ? $this->approvedLogbooksQuery($siswa, $periodePkl)->count()
            : 0;
        $recentLogbooks = $siswa && $periodePkl
            ? Jurnal::query()
                ->where('siswa_id', $siswa->id)
                ->whereDate('tanggal', '>=', $periodePkl->tanggal_mulai)
                ->whereDate('tanggal', '<=', $periodePkl->tanggal_selesai)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(8)
                ->get(['id', 'tanggal', 'kegiatan', 'status', 'is_draft', 'foto'])
            : collect();
        $submittedLogbooksCount = $siswa && $periodePkl
            ? Jurnal::query()
                ->where('siswa_id', $siswa->id)
                ->where('is_draft', false)
                ->whereDate('tanggal', '>=', $periodePkl->tanggal_mulai)
                ->whereDate('tanggal', '<=', $periodePkl->tanggal_selesai)
                ->count()
            : 0;
        $draftLogbooksCount = $siswa && $periodePkl
            ? Jurnal::query()
                ->where('siswa_id', $siswa->id)
                ->where('is_draft', true)
                ->whereDate('tanggal', '>=', $periodePkl->tanggal_mulai)
                ->whereDate('tanggal', '<=', $periodePkl->tanggal_selesai)
                ->count()
            : 0;
        $nilaiDirilis = $periodePkl !== null && $periodePkl->nilai_dirilis_at !== null;
        $penilaiSudahMengisi = $periodePkl && $siswa
            ? $siswa->penilaians()->where('periode_pkl_id', $periodePkl->id)->pluck('penilai')->unique()
            : collect();
        $penilaians = $nilaiDirilis && $siswa
            ? $siswa->penilaians()->where('periode_pkl_id', $periodePkl->id)->get()
            : collect();
        $nilaiAkhir = $nilaiDirilis && $siswa && $periodePkl
            ? $calculator->calculate($siswa, $periodePkl, $penilaians)
            : null;
        $nilaiFinalTersedia = $nilaiDirilis && $nilaiAkhir !== null;
        $jumlahPenilaiLengkap = $penilaiSudahMengisi->intersect(['Industri', 'Guru'])->count();
        $nilaiIndustri = $penilaians->firstWhere('penilai', 'Industri');
        $nilaiGuru = $penilaians->firstWhere('penilai', 'Guru');
        $latestSupervisorNote = $siswa && $periodePkl
            ? $this->approvedLogbooksQuery($siswa, $periodePkl)
                ->whereNotNull('catatan_pembimbing')
                ->first()
            : null;
        $logbookSelesai = $submittedLogbooksCount > 0 && $submittedLogbooksCount === $approvedLogbooksCount;
        $persentaseLogbookDisetujui = $submittedLogbooksCount > 0
            ? (int) round($approvedLogbooksCount / $submittedLogbooksCount * 100)
            : 0;
        $requirements = [
            [
                'icon' => 'fa-book-open',
                'title' => 'Logbook PKL yang disetujui',
                'detail' => $approvedLogbooksCount.' catatan sah',
                'status' => $approvedLogbooksCount > 0 ? 'Tersedia' : 'Belum tersedia',
                'href' => route('siswa.logbook'),
                'tone' => $approvedLogbooksCount > 0 ? 'text-emerald-700' : 'text-slate-500',
            ],
            [
                'icon' => 'fa-user-check',
                'title' => 'Penilaian dari pembimbing DUDI dan guru',
                'detail' => $jumlahPenilaiLengkap.'/2 penilai sudah mengisi',
                'status' => $jumlahPenilaiLengkap === 2 ? 'Lengkap' : ($jumlahPenilaiLengkap > 0 ? 'Dalam proses' : 'Belum dimulai'),
                'href' => route('siswa.penilaian'),
                'tone' => $jumlahPenilaiLengkap === 2 ? 'text-emerald-700' : ($jumlahPenilaiLengkap > 0 ? 'text-amber-700' : 'text-slate-500'),
            ],
            [
                'icon' => 'fa-award',
                'title' => 'Rilis nilai akhir oleh admin',
                'detail' => $nilaiFinalTersedia ? 'Nilai telah dibuka untuk siswa' : 'Nilai tampil setelah lengkap dan dirilis admin',
                'status' => $nilaiFinalTersedia ? 'Selesai' : 'Menunggu',
                'href' => route('siswa.laporan').'#rekap-nilai',
                'tone' => $nilaiFinalTersedia ? 'text-emerald-700' : 'text-amber-700',
            ],
        ];
        $scoreCards = [
            ['label' => 'Teknis DUDI', 'score' => $nilaiIndustri?->nilai_teknis],
            ['label' => 'Sikap DUDI', 'score' => $nilaiIndustri?->nilai_non_teknis],
            ['label' => 'Laporan Guru', 'score' => $nilaiGuru?->nilai_teknis],
        ];

        $presentasiTerjadwal = $periodePkl?->presentasi_at !== null;
        $statusCards = [
            [
                'title' => 'Penyusunan Laporan PKL',
                'icon' => 'fa-file-pen',
                'href' => route('siswa.logbook'),
                'status' => $logbookSelesai ? 'selesai' : (($submittedLogbooksCount > 0 || $draftLogbooksCount > 0) ? 'proses' : 'belum'),
                'status_label' => $logbookSelesai ? 'Lengkap' : (($submittedLogbooksCount > 0 || $draftLogbooksCount > 0) ? 'Berjalan' : 'Belum dimulai'),
                'metric' => $submittedLogbooksCount > 0
                    ? $approvedLogbooksCount.' / '.$submittedLogbooksCount.' logbook'
                    : ($draftLogbooksCount > 0 ? $draftLogbooksCount.' draf logbook' : 'Belum ada logbook'),
                'progress' => $persentaseLogbookDisetujui,
                'description' => $draftLogbooksCount > 0
                    ? 'Draf masih perlu diajukan.'
                    : ($submittedLogbooksCount > 0
                        ? $approvedLogbooksCount.' disetujui pembimbing.'
                        : 'Belum ada logbook pada periode ini.'),
            ],
            [
                'title' => 'Telaah Guru Pembimbing',
                'icon' => 'fa-magnifying-glass',
                'href' => route('siswa.penilaian'),
                'status' => $penilaiSudahMengisi->contains('Guru') ? 'selesai' : 'proses',
                'status_label' => $penilaiSudahMengisi->contains('Guru') ? 'Selesai' : 'Menunggu',
                'metric' => $penilaiSudahMengisi->contains('Guru') ? 'Penilaian selesai' : 'Menunggu penilaian',
                'progress' => $penilaiSudahMengisi->contains('Guru') ? 100 : 0,
                'description' => $periodePkl === null
                    ? 'Penilaian tersedia setelah penempatan disetujui.'
                    : 'Penilaian guru untuk periode ini.',
            ],
            [
                'title' => 'Penilaian Pembimbing DUDI',
                'icon' => 'fa-clipboard-check',
                'href' => route('siswa.penilaian'),
                'status' => $penilaiSudahMengisi->contains('Industri') ? 'selesai' : 'proses',
                'status_label' => $penilaiSudahMengisi->contains('Industri') ? 'Selesai' : 'Menunggu',
                'metric' => $penilaiSudahMengisi->contains('Industri') ? 'Penilaian selesai' : 'Menunggu penilaian',
                'progress' => $penilaiSudahMengisi->contains('Industri') ? 100 : 0,
                'description' => 'Penilaian pembimbing DUDI.',
            ],
            [
                'title' => 'Presentasi Laporan PKL',
                'icon' => 'fa-person-chalkboard',
                'href' => null,
                'status' => $presentasiTerjadwal ? 'proses' : 'belum',
                'status_label' => $presentasiTerjadwal ? 'Terjadwal' : 'Belum dijadwalkan',
                'metric' => $presentasiTerjadwal
                    ? $periodePkl->presentasi_at->format('d/m/Y H:i').' WIB'
                    : 'Jadwal belum tersedia',
                'progress' => $presentasiTerjadwal ? 100 : 0,
                'description' => $presentasiTerjadwal
                    ? trim(($periodePkl->presentasi_lokasi ?? 'Lokasi belum ditentukan')
                        .($periodePkl->catatan_presentasi ? ' · '.$periodePkl->catatan_presentasi : ''))
                                       : 'Sekolah belum menetapkan jadwal presentasi untuk periode ini.',
            ],
            [
                'title' => 'Rekap Nilai Akhir',
                'icon' => 'fa-award',
                'href' => route('siswa.laporan').'#rekap-nilai',
                'status' => $nilaiFinalTersedia ? 'selesai' : 'proses',
                'status_label' => $nilaiFinalTersedia ? 'Selesai' : 'Menunggu',
                'metric' => $nilaiFinalTersedia ? 'Nilai tersedia' : 'Menunggu rilis nilai',
                'progress' => $nilaiFinalTersedia ? 100 : 0,
                               'description' => 'Rekap berdasarkan penilaian pada periode PKL ini.',
            ],
        ];
        $overallProgress = (int) round(collect($statusCards)->sum('progress') / count($statusCards));

        return view('siswa.laporan', compact(
            'siswa', 'penempatan', 'periodePkl', 'approvedLogbooksCount', 'penilaians', 'nilaiDirilis', 'nilaiFinalTersedia', 'nilaiAkhir',
            'submittedLogbooksCount', 'draftLogbooksCount', 'recentLogbooks', 'nilaiIndustri', 'nilaiGuru', 'statusCards',
            'latestSupervisorNote', 'requirements', 'scoreCards', 'overallProgress'
        ));
    }

    public function startChapterOne(Request $request): RedirectResponse
    {
        $siswa = $request->user()->siswa()->firstOrFail();
        $penempatanTerbaru = $siswa->penempatans()->latest('id')->first();
        $penempatan = $penempatanTerbaru?->status === 'disetujui' ? $penempatanTerbaru : null;

        abort_unless($penempatan?->periodePkl, 404, 'Belum ada penempatan yang disetujui.');

        Penempatan::query()
            ->whereKey($penempatan->id)
            ->whereNull('bab1_started_at')
            ->update(['bab1_started_at' => now()]);

        return to_route('siswa.laporan')->with('status', 'Waktu mulai Bab I berhasil dicatat.');
    }

    public function exportLogbooks(Request $request): StreamedResponse
    {
        $siswa = $request->user()->siswa()->firstOrFail();
        $penempatan = $this->approvedPlacement($siswa);
        abort_unless($penempatan?->periodePkl, 404, 'Belum ada penempatan yang disetujui.');

        $rows = $this->approvedLogbooks($siswa, $penempatan->periodePkl)
            ->map(fn (Jurnal $jurnal): array => [
                $jurnal->tanggal?->toDateString() ?? '',
                $jurnal->jam_mulai,
                $jurnal->jam_selesai,
                $jurnal->kegiatan,
                $jurnal->hasil,
                $jurnal->kendala,
                $jurnal->catatan_pembimbing,
            ])
            ->all();
        abort_if($rows === [], 404, 'Belum ada logbook disetujui untuk diekspor.');

        return $this->csvDownload(
            'logbook-disetujui-'.$siswa->nis.'-'.str_replace('/', '-', $penempatan->periodePkl->tahun_ajaran).'.csv',
            ['Tanggal', 'Jam Mulai', 'Jam Selesai', 'Kegiatan', 'Hasil', 'Kendala', 'Catatan Pembimbing'],
            $rows,
        );
    }

    public function exportGrades(Request $request, PenilaianFinalCalculator $calculator): StreamedResponse
    {
        $siswa = $request->user()->siswa()->firstOrFail();
        $penempatan = $this->approvedPlacement($siswa);
        $periodePkl = $penempatan?->periodePkl;
        abort_unless($periodePkl?->nilai_dirilis_at, 404, 'Nilai belum dirilis untuk periode ini.');

        $penilaians = $siswa->penilaians()->where('periode_pkl_id', $periodePkl->id)->get();
        $nilaiDudi = $penilaians->firstWhere('penilai', 'Industri');
        $nilaiGuru = $penilaians->firstWhere('penilai', 'Guru');
        $nilaiAkhir = $calculator->calculate($siswa, $periodePkl, $penilaians);

        return $this->csvDownload(
            'nilai-pkl-'.$siswa->nis.'-'.str_replace('/', '-', $periodePkl->tahun_ajaran).'.csv',
            ['Nama Siswa', 'NIS', 'Jurusan', 'Periode', 'Nilai Teknis DUDI', 'Nilai Sikap DUDI', 'Nilai Laporan Guru', 'Nilai Akhir'],
            [[
                $siswa->nama,
                $siswa->nis,
                $siswa->jurusan,
                $periodePkl->tahun_ajaran,
                $nilaiDudi?->nilai_teknis,
                $nilaiDudi?->nilai_non_teknis,
                $nilaiGuru?->nilai_teknis,
                $nilaiAkhir,
            ]],
        );
    }

    private function approvedPlacement(Siswa $siswa): ?Penempatan
    {
        return $siswa->penempatans()
            ->where('status', 'disetujui')
            ->with(['periodePkl', 'dudi'])
            ->latest('id')
            ->get()
            ->sortBy(fn (Penempatan $penempatan): int => match ($penempatan->periodePkl?->status) {
                'berjalan' => 0,
                'pengajuan' => 1,
                'persiapan' => 2,
                'penilaian' => 3,
                default => 4,
            })
            ->first();
    }

    /**
     * @return Collection<int, Jurnal>
     */
    private function approvedLogbooks(Siswa $siswa, PeriodePkl $periodePkl): Collection
    {
        return $this->approvedLogbooksQuery($siswa, $periodePkl)->get();
    }

    private function approvedLogbooksQuery(Siswa $siswa, PeriodePkl $periodePkl): Builder
    {
        return Jurnal::query()
            ->where('siswa_id', $siswa->id)
            ->where('is_draft', false)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal', '>=', $periodePkl->tanggal_mulai)
            ->whereDate('tanggal', '<=', $periodePkl->tanggal_selesai)
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at');
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function csvDownload(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(static function () use ($headers, $rows): void {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers, ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($file, $row, ';', '"', '');
            }

            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

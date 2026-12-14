<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Support\PenilaianFinalCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request, PenilaianFinalCalculator $calculator): View
    {
        $siswa = $request->user()->siswa()->first();
        $penempatanTerbaru = $siswa
            ? $siswa->penempatans()->with(['periodePkl', 'dudi'])->latest('id')->first()
            : null;
        $penempatan = $penempatanTerbaru?->status === 'disetujui' ? $penempatanTerbaru : null;
        $periodePkl = $penempatan?->periodePkl;
        $logbooks = $siswa && $periodePkl
            ? $this->approvedLogbooksQuery($siswa, $periodePkl)
                ->paginate(5, ['*'], 'riwayat_page')
                ->withQueryString()
            : collect();
        $recentLogbooks = $siswa && $periodePkl
            ? Jurnal::query()
                ->where('siswa_id', $siswa->id)
                ->whereBetween('tanggal', [$periodePkl->tanggal_mulai, $periodePkl->tanggal_selesai])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(8)
                ->get(['id', 'tanggal', 'kegiatan', 'status', 'is_draft', 'foto'])
            : collect();
        $submittedLogbooksCount = $siswa && $periodePkl
            ? Jurnal::query()
                ->where('siswa_id', $siswa->id)
                ->where('is_draft', false)
                ->whereBetween('tanggal', [$periodePkl->tanggal_mulai, $periodePkl->tanggal_selesai])
                ->count()
            : 0;
        $draftLogbooksCount = $siswa && $periodePkl
            ? Jurnal::query()
                ->where('siswa_id', $siswa->id)
                ->where('is_draft', true)
                ->whereBetween('tanggal', [$periodePkl->tanggal_mulai, $periodePkl->tanggal_selesai])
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
        $jumlahPenilaiLengkap = $penilaiSudahMengisi->intersect(['Industri', 'Guru'])->count();
        $nilaiIndustri = $penilaians->firstWhere('penilai', 'Industri');
        $nilaiGuru = $penilaians->firstWhere('penilai', 'Guru');
        $latestSupervisorNote = $logbooks->last(fn (Jurnal $logbook): bool => filled($logbook->catatan_pembimbing));
        $penempatanMenungguPersetujuan = in_array($penempatanTerbaru?->status, ['menunggu_dudi', 'menunggu_persetujuan'], true);
        $penempatanDitolak = $penempatanTerbaru?->status === 'ditolak';
        $logbookSelesai = $submittedLogbooksCount > 0 && $submittedLogbooksCount === $logbooks->count();
        $persentaseLogbookDisetujui = $submittedLogbooksCount > 0
            ? (int) round($logbooks->count() / $submittedLogbooksCount * 100)
            : ($draftLogbooksCount > 0 ? 10 : 0);
        $requirements = [
            [
                'icon' => 'fa-book-open',
                'title' => 'Logbook PKL yang disetujui',
                'detail' => $logbooks->count().' catatan sah',
                'status' => $logbooks->isNotEmpty() ? 'Tersedia' : 'Belum tersedia',
                'href' => route('siswa.logbook'),
                'tone' => $logbooks->isNotEmpty() ? 'text-emerald-700' : 'text-slate-500',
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
                'detail' => $nilaiDirilis ? 'Nilai telah dibuka untuk siswa' : 'Nilai tampil setelah rilis admin',
                'status' => $nilaiDirilis ? 'Selesai' : 'Menunggu',
                'href' => route('siswa.laporan').'#rekap-nilai',
                'tone' => $nilaiDirilis ? 'text-emerald-700' : 'text-amber-700',
            ],
        ];
        $scoreCards = [
            ['label' => 'Teknis DUDI', 'score' => $nilaiIndustri?->nilai_teknis],
            ['label' => 'Sikap DUDI', 'score' => $nilaiIndustri?->nilai_non_teknis],
            ['label' => 'Laporan Guru', 'score' => $nilaiGuru?->nilai_teknis],
        ];

        $statusCards = [
            [
                'title' => 'Penempatan PKL',
                'href' => route('siswa.penempatan'),
                'status' => $penempatan !== null ? 'selesai' : (($penempatanMenungguPersetujuan || $penempatanDitolak) ? 'proses' : 'belum'),
                'progress' => $penempatan !== null ? 100 : (($penempatanMenungguPersetujuan || $penempatanDitolak) ? 55 : 0),
                'description' => $penempatan !== null
                    ? 'Penempatan di '.$penempatan->dudi?->nama_dudi.' sudah disetujui.'
                    : ($penempatanDitolak
                        ? 'Penempatan ditolak DUDI. Menunggu admin mengajukan penempatan baru.'
                        : ($penempatanMenungguPersetujuan
                            ? 'Penempatan sedang menunggu konfirmasi DUDI atau persetujuan kepala sekolah.'
                            : 'Belum ada penempatan PKL untuk periode ini.')),
            ],
            [
                'title' => 'Jurnal & logbook',
                'href' => route('siswa.logbook'),
                'status' => $logbookSelesai ? 'selesai' : (($submittedLogbooksCount > 0 || $draftLogbooksCount > 0) ? 'proses' : 'belum'),
                'progress' => $logbookSelesai ? 100 : $persentaseLogbookDisetujui,
                'description' => $periodePkl === null
                    ? 'Mulai mengisi logbook setelah penempatan disetujui.'
                    : ($submittedLogbooksCount > 0
                        ? $logbooks->count().' dari '.$submittedLogbooksCount.' logbook sudah disetujui pembimbing.'
                        : ($draftLogbooksCount > 0
                            ? $draftLogbooksCount.' draf logbook belum diajukan.'
                            : 'Belum ada logbook yang diajukan pada periode ini.')),
            ],
            [
                'title' => 'Penilaian pembimbing',
                'href' => route('siswa.penilaian'),
                'status' => $jumlahPenilaiLengkap === 2 ? 'selesai' : ($jumlahPenilaiLengkap > 0 ? 'proses' : 'belum'),
                'progress' => $jumlahPenilaiLengkap * 50,
                'description' => $periodePkl === null
                    ? 'Menunggu penempatan disetujui sebelum penilaian dimulai.'
                    : $jumlahPenilaiLengkap.'/2 penilai sudah mengisi nilai untuk periode ini.',
            ],
            [
                'title' => 'Rekapitulasi nilai',
                'href' => route('siswa.laporan').'#rekap-nilai',
                'status' => $nilaiDirilis && $nilaiAkhir !== null ? 'selesai' : ($jumlahPenilaiLengkap > 0 ? 'proses' : 'belum'),
                'progress' => $nilaiDirilis && $nilaiAkhir !== null ? 100 : ($jumlahPenilaiLengkap === 2 ? 80 : ($jumlahPenilaiLengkap > 0 ? 40 : 0)),
                'description' => $nilaiDirilis && $nilaiAkhir !== null
                    ? 'Nilai akhir sudah dirilis dan siap dilihat atau diunduh.'
                    : ($jumlahPenilaiLengkap > 0
                        ? 'Nilai sedang direkap; hasil tampil setelah admin merilisnya.'
                        : 'Belum ada nilai yang dapat direkap pada periode ini.'),
            ],
        ];

        return view('siswa.laporan', compact(
            'siswa', 'penempatan', 'periodePkl', 'logbooks', 'penilaians', 'nilaiDirilis', 'nilaiAkhir',
            'submittedLogbooksCount', 'draftLogbooksCount', 'recentLogbooks', 'nilaiIndustri', 'nilaiGuru', 'statusCards',
            'latestSupervisorNote', 'requirements', 'scoreCards'
        ));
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
            ->whereBetween('tanggal', [$periodePkl->tanggal_mulai, $periodePkl->tanggal_selesai])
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

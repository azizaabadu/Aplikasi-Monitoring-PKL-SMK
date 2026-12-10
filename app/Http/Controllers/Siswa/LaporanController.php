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
        $penempatan = $siswa ? $this->approvedPlacement($siswa) : null;
        $periodePkl = $penempatan?->periodePkl;
        $logbooks = $siswa && $periodePkl
            ? $this->approvedLogbooksQuery($siswa, $periodePkl)
                ->paginate(5, ['*'], 'riwayat_page')
                ->withQueryString()
            : collect();
        $nilaiDirilis = $periodePkl?->nilai_dirilis_at !== null;
        $penilaians = $nilaiDirilis && $siswa
            ? $siswa->penilaians()->where('periode_pkl_id', $periodePkl->id)->get()
            : collect();
        $nilaiAkhir = $nilaiDirilis && $siswa && $periodePkl
            ? $calculator->calculate($siswa, $periodePkl, $penilaians)
            : null;

        return view('siswa.laporan', compact(
            'siswa', 'penempatan', 'periodePkl', 'logbooks', 'penilaians', 'nilaiDirilis', 'nilaiAkhir'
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

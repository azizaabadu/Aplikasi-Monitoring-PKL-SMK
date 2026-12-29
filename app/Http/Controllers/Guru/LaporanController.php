<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\KunjunganMonitoring;
use App\Models\Siswa;
use App\Support\PdfReport;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $guru = $this->guruFor($request);
        $siswaIds = Siswa::query()->where('guru_id', $guru->id)->select('id');

        $summary = [
            'students' => (clone $siswaIds)->count(),
            'logbooks' => Jurnal::query()
                ->whereIn('siswa_id', (clone $siswaIds))
                ->where('is_draft', false)
                ->where('status', 'Disetujui')
                ->count(),
            'grades' => (clone $siswaIds)->count(),
            'visits' => KunjunganMonitoring::query()->where('guru_id', $guru->id)->count(),
            'attendance' => Absensi::query()->whereIn('siswa_id', (clone $siswaIds))->count(),
        ];

        return view('guru.laporan', compact('summary'));
    }

    public function approvedLogbooks(Request $request, PdfReport $pdfReport): StreamedResponse
    {
        $guru = $this->guruFor($request);
        $logbooks = Jurnal::query()
            ->whereIn('siswa_id', Siswa::query()->where('guru_id', $guru->id)->select('id'))
            ->where('is_draft', false)
            ->where('status', 'Disetujui')
            ->with(['siswa:id,nama', 'siswa.penempatans' => fn ($query) => $query->where('status', 'disetujui')->latest('id')->limit(1)->with('dudi:id,nama_dudi')])
            ->orderBy('tanggal')
            ->get();

        $lines = $logbooks->values()->flatMap(fn (Jurnal $jurnal, int $index): array => [
            'LOGBOOK '.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
            'Tanggal : '.($jurnal->tanggal?->translatedFormat('d M Y') ?? 'Tanpa tanggal'),
            'Siswa   : '.($jurnal->siswa?->nama ?? 'Siswa'),
            'Mitra   : '.($jurnal->siswa?->penempatans?->first()?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan'),
            'Kegiatan: '.$jurnal->kegiatan,
            'Hasil   : '.($jurnal->hasil ?: '-'),
            'Kendala : '.($jurnal->kendala ?: '-'),
            str_repeat('-', 86),
        ])->all();

        return $pdfReport->download('Arsip Logbook Disahkan', $lines, 'arsip-logbook-disahkan.pdf');
    }

    public function grades(Request $request): StreamedResponse
    {
        $guru = $this->guruFor($request);
        $siswas = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with([
                'penilaians',
                'penempatans' => fn ($query) => $query->where('status', 'disetujui')->orderByDesc('id')->with('dudi:id,nama_dudi'),
            ])
            ->orderBy('jurusan')
            ->orderBy('nama')
            ->get();
        $rows = $siswas->map(function (Siswa $siswa): array {
            $periodeId = $siswa->penempatans->first()?->periode_pkl_id;
            $nilaiPeriodeIni = $siswa->penilaians->where('periode_pkl_id', $periodeId);
            $nilaiDudi = $nilaiPeriodeIni->firstWhere('penilai', 'Industri');
            $nilaiGuru = $nilaiPeriodeIni->firstWhere('penilai', 'Guru');
            $nilaiSikap = $nilaiDudi?->nilai_non_teknis;
            $nilaiTeknis = $nilaiDudi?->nilai_teknis;
            $nilaiLaporan = $nilaiGuru?->nilai_teknis;
            $nilaiAkhir = $nilaiSikap !== null && $nilaiTeknis !== null && $nilaiLaporan !== null
                ? round(($nilaiSikap * 0.3) + ($nilaiTeknis * 0.5) + ($nilaiLaporan * 0.2), 2)
                : '';

            return [
                $siswa->jurusan,
                $siswa->nama,
                $siswa->nis,
                $siswa->penempatans->first()?->dudi?->nama_dudi ?? '',
                $nilaiSikap ?? '',
                $nilaiTeknis ?? '',
                $nilaiLaporan ?? '',
                $nilaiAkhir,
            ];
        })->all();

        return $this->csvDownload(
            'rekap-nilai-akhir-per-jurusan-'.str_replace('/', '-', (string) config('app.academic_year')).'.csv',
            ['Jurusan', 'Nama Siswa', 'NIS', 'Mitra DUDI', 'Nilai Sikap DUDI (30%)', 'Nilai Teknis DUDI (50%)', 'Nilai Laporan Guru (20%)', 'Nilai Akhir'],
            $rows,
        );
    }

    public function visits(Request $request, PdfReport $pdfReport): StreamedResponse
    {
        $guru = $this->guruFor($request);
        $visits = KunjunganMonitoring::query()
            ->where('guru_id', $guru->id)
            ->with(['siswa:id,nama,dudi_id', 'dudi:id,nama_dudi'])
            ->orderBy('tanggal')
            ->get();
        $lines = $visits->values()->flatMap(fn (KunjunganMonitoring $visit, int $index): array => [
            'KUNJUNGAN '.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
            'Tanggal         : '.$visit->tanggal->translatedFormat('d M Y'),
            'Siswa           : '.($visit->siswa?->nama ?? 'Siswa'),
            'Mitra           : '.($visit->dudi?->nama_dudi ?? 'Mitra belum ditetapkan'),
            'Jenis catatan   : '.($visit->internal ? 'Internal guru' : 'Catatan umum'),
            'Kondisi siswa   : '.$visit->kondisi_siswa,
            'Kondisi tempat  : '.$visit->kondisi_tempat,
            'Tindak lanjut   : '.$visit->tindak_lanjut,
            str_repeat('-', 86),
        ])->all();

        return $pdfReport->download('Rekap Kunjungan Monitoring', $lines, 'rekap-kunjungan-monitoring.pdf');
    }

    public function attendance(Request $request): StreamedResponse
    {
        $guru = $this->guruFor($request);
        $records = Absensi::query()
            ->whereIn('siswa_id', Siswa::query()->where('guru_id', $guru->id)->select('id'))
            ->with(['siswa:id,nama', 'siswa.penempatans' => fn ($query) => $query->where('status', 'disetujui')->latest('id')->limit(1)->with('dudi:id,nama_dudi')])
            ->orderBy('tanggal')
            ->get();
        $rows = $records->map(fn (Absensi $record): array => [
            $record->tanggal?->toDateString() ?? '',
            $record->siswa?->nama ?? 'Siswa',
            $record->siswa?->penempatans?->first()?->dudi?->nama_dudi ?? '',
            $record->status,
            $record->jam_masuk,
            $record->lokasi,
        ])->all();

        return $this->csvDownload(
            'rekap-kehadiran-checkin-'.str_replace('/', '-', (string) config('app.academic_year')).'.csv',
            ['Tanggal', 'Nama Siswa', 'Mitra DUDI', 'Status Kehadiran', 'Jam Masuk', 'Lokasi Check-in'],
            $rows,
        );
    }

    private function guruFor(Request $request): Guru
    {
        $guru = Guru::query()->where('user_id', $request->user()->id)->first();
        abort_unless($guru, 403, 'Profil guru pembimbing tidak ditemukan.');

        return $guru;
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

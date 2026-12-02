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
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function approvedLogbooks(Request $request, PdfReport $pdfReport): StreamedResponse
    {
        $guru = $this->guruFor($request);
        $logbooks = Jurnal::query()
            ->whereIn('siswa_id', Siswa::query()->where('guru_id', $guru->id)->select('id'))
            ->where('is_draft', false)
            ->where('status', 'Disetujui')
            ->with(['siswa:id,nama,dudi_id', 'siswa.dudi:id,nama_dudi'])
            ->orderBy('tanggal')
            ->get();

        $lines = $logbooks->map(fn (Jurnal $jurnal): string => implode(' | ', [
            $jurnal->tanggal?->translatedFormat('d M Y') ?? 'Tanpa tanggal',
            $jurnal->siswa?->nama ?? 'Siswa',
            $jurnal->siswa?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan',
            'Kegiatan: '.$jurnal->kegiatan,
            'Hasil: '.($jurnal->hasil ?: '-'),
            'Kendala: '.($jurnal->kendala ?: '-'),
        ]))->all();

        return $pdfReport->download('Arsip Logbook Disahkan', $lines, 'arsip-logbook-disahkan.pdf');
    }

    public function grades(Request $request): StreamedResponse
    {
        $guru = $this->guruFor($request);
        $siswas = Siswa::query()
            ->where('guru_id', $guru->id)
            ->with(['dudi:id,nama_dudi', 'penilaians'])
            ->orderBy('jurusan')
            ->orderBy('nama')
            ->get();
        $rows = $siswas->map(function (Siswa $siswa): array {
            $nilaiDudi = $siswa->penilaians->firstWhere('penilai', 'Industri');
            $nilaiGuru = $siswa->penilaians->firstWhere('penilai', 'Guru');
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
                $siswa->dudi?->nama_dudi ?? '',
                $nilaiSikap ?? '',
                $nilaiTeknis ?? '',
                $nilaiLaporan ?? '',
                $nilaiAkhir,
            ];
        })->all();

        return $this->csvDownload(
            'rekap-nilai-akhir-per-jurusan-2026-2027.csv',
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
        $lines = $visits->map(fn (KunjunganMonitoring $visit): string => implode(' | ', [
            $visit->tanggal->translatedFormat('d M Y'),
            $visit->siswa?->nama ?? 'Siswa',
            $visit->dudi?->nama_dudi ?? 'Mitra belum ditetapkan',
            'Kondisi siswa: '.$visit->kondisi_siswa,
            'Kondisi tempat: '.$visit->kondisi_tempat,
            'Tindak lanjut: '.$visit->tindak_lanjut,
            $visit->internal ? 'Catatan internal' : 'Catatan umum',
        ]))->all();

        return $pdfReport->download('Rekap Kunjungan Monitoring', $lines, 'rekap-kunjungan-monitoring.pdf');
    }

    public function attendance(Request $request): StreamedResponse
    {
        $guru = $this->guruFor($request);
        $records = Absensi::query()
            ->whereIn('siswa_id', Siswa::query()->where('guru_id', $guru->id)->select('id'))
            ->with(['siswa:id,nama,dudi_id', 'siswa.dudi:id,nama_dudi'])
            ->orderBy('tanggal')
            ->get();
        $rows = $records->map(fn (Absensi $record): array => [
            $record->tanggal?->toDateString() ?? '',
            $record->siswa?->nama ?? 'Siswa',
            $record->siswa?->dudi?->nama_dudi ?? '',
            $record->status,
            $record->jam_masuk,
            $record->lokasi,
        ])->all();

        return $this->csvDownload(
            'rekap-kehadiran-checkin-2026-2027.csv',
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

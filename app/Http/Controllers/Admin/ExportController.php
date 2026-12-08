<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Support\TenantContext;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function dashboard(): StreamedResponse
    {
        $period = $this->activePeriod();
        $placements = Penempatan::query()->where('periode_pkl_id', $period?->id);
        $attendance = Absensi::query()->whereDate('tanggal', today());
        $activeDudiIds = DudiSekolah::query()
            ->where('sekolah_id', app(TenantContext::class)->sekolahId())
            ->where('status', 'aktif')
            ->select('dudi_id');
        if ($period !== null) {
            $attendance->whereHas('siswa.penempatans', fn ($query) => $query->where('periode_pkl_id', $period->id)->where('status', 'disetujui'));
        }
        $rows = [
            ['Tahun Ajaran', $period?->tahun_ajaran ?? config('app.academic_year')],
            ['Periode', $period?->status ?? 'Belum diatur'],
            ['Jumlah Siswa', Siswa::query()->count()],
            ['Penempatan Disetujui', (clone $placements)->where('status', 'disetujui')->count()],
            ['Penempatan Menunggu', (clone $placements)->where('status', 'menunggu_persetujuan')->count()],
            ['Mitra DUDI Aktif', Dudi::query()->where('aktif', true)->whereIn('id', $activeDudiIds)->count()],
            ['Total Kuota DUDI', $period ? DudiKuota::query()->where('periode_pkl_id', $period->id)->sum('kuota') : 0],
            ['Hadir Hari Ini', (clone $attendance)->where('status', 'Hadir')->count()],
            ['Izin / Sakit Hari Ini', (clone $attendance)->whereIn('status', ['Izin', 'Sakit'])->count()],
            ['Alfa Hari Ini', (clone $attendance)->where('status', 'Alfa')->count()],
        ];

        return $this->csv('ringkasan-pkl-'.str_replace('/', '-', $period?->tahun_ajaran ?? 'terkini').'.csv', ['Metrik', 'Nilai'], $rows);
    }

    public function placements(): StreamedResponse
    {
        $period = $this->activePeriod();
        $students = Siswa::query()
            ->with(['guru:id,nama,nip', 'penempatans' => fn ($query) => $query
                ->when($period !== null, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $period->id))
                ->with(['dudi:id,nama_dudi', 'periodePkl:id,tahun_ajaran'])])
            ->orderBy('nama')
            ->get();
        $rows = $students->map(function (Siswa $siswa) use ($period): array {
            $placement = $siswa->penempatans->first();

            return [
                $period?->tahun_ajaran ?? $placement?->periodePkl?->tahun_ajaran ?? '',
                $siswa->nis,
                $siswa->nama,
                $siswa->kelas,
                $siswa->jurusan,
                $placement?->dudi?->nama_dudi ?? '',
                $siswa->guru?->nama ?? '',
                $siswa->guru?->nip ?? '',
                $placement?->status ?? 'Belum ditempatkan',
            ];
        })->all();

        return $this->csv('rekap-penempatan-siswa.csv', ['Tahun Ajaran', 'NIS', 'Nama Siswa', 'Kelas', 'Jurusan', 'DUDI', 'Guru Pembimbing', 'NIP Guru', 'Status Penempatan'], $rows);
    }

    private function activePeriod(): ?PeriodePkl
    {
        return PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan', 'persiapan', 'penilaian'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 WHEN status = 'pengajuan' THEN 1 WHEN status = 'persiapan' THEN 2 ELSE 3 END")
            ->latest('tanggal_mulai')
            ->first();
    }

    /** @param array<int, string> $headers @param array<int, array<int, mixed>> $rows */
    private function csv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(static function () use ($headers, $rows): void {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers, ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($file, array_map(static function (mixed $value): string|int|float|null {
                    if (! is_string($value)) {
                        return $value;
                    }

                    return preg_match('/^[=+@\-]/', $value) ? "'".$value : $value;
                }, $row), ';', '"', '');
            }
            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

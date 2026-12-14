<?php

namespace App\Http\Controllers\Kepsek;

use App\Exports\RekapNilaiExport;
use App\Http\Controllers\Controller;
use App\Services\KepatuhanLogbookService;
use App\Services\PenilaianFinalCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

class RekapNilaiController extends Controller
{
    public function __construct(
        protected PenilaianFinalCalculator $calculator
    ) {}

    public function index(Request $request)
    {
        [$daftarPeriode, $periodeAktif, $jurusanList, $selectedJurusan, $selectedMitra, $mitraList, $komponenHeaders, $rekapData]
            = $this->buildRekapContext($request);

        return view('kepsek.penilaian', compact(
            'daftarPeriode',
            'periodeAktif',
            'jurusanList',
            'selectedJurusan',
            'selectedMitra',
            'mitraList',
            'komponenHeaders',
            'rekapData'
        ));
    }

    public function export(Request $request)
    {
        [, $periodeAktif, , $selectedJurusan, , , $komponenHeaders, $rekapData]
            = $this->buildRekapContext($request);

        if (! $periodeAktif) {
            return back()->with('error', 'Periode PKL tidak ditemukan untuk diekspor.');
        }

        $namaJurusan = $selectedJurusan ?: 'Semua-Jurusan';
        $namaPeriode = $periodeAktif->tahun_ajaran ?? ('Periode-'.$periodeAktif->id);

        $export = new RekapNilaiExport($rekapData, $komponenHeaders, $namaPeriode, $namaJurusan);
        $slugFile = 'rekap-nilai-pkl-'.Str::slug($namaJurusan).'-'.Str::slug($namaPeriode);

        if (class_exists(Excel::class)) {
            $sheetWrapper = new class($export) implements FromArray, ShouldAutoSize, WithHeadings
            {
                public function __construct(private RekapNilaiExport $inner) {}

                public function array(): array
                {
                    return $this->inner->array();
                }

                public function headings(): array
                {
                    return $this->inner->headings();
                }
            };

            return Excel::download($sheetWrapper, $slugFile.'.xlsx');
        }

        return response($export->toSpreadsheetXml(), 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$slugFile.'.xls"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function buildRekapContext(Request $request): array
    {
        $daftarPeriode = DB::table('periode_pkl')
            ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'penilaian' THEN 1 WHEN LOWER(status) = 'pengajuan' THEN 2 WHEN LOWER(status) = 'persiapan' THEN 3 ELSE 4 END")
            ->orderByDesc('tanggal_mulai')
            ->get();

        $periodeAktif = $request->filled('periode_id')
            ? $daftarPeriode->firstWhere('id', (int) $request->periode_id)
            : $daftarPeriode->first();

        $jurusanList = Schema::hasTable('jurusan')
            ? DB::table('jurusan')->orderBy('nama_jurusan')->pluck('nama_jurusan')
            : DB::table('siswas')->whereNotNull('jurusan')->distinct()->orderBy('jurusan')->pluck('jurusan');

        $selectedJurusan = $request->input('jurusan');
        $selectedMitra = $request->filled('mitra_id') ? (int) $request->mitra_id : null;

        if (! $periodeAktif) {
            return [$daftarPeriode, null, $jurusanList, $selectedJurusan, $selectedMitra, collect(), collect(), collect()];
        }

        $mitraList = DB::table('dudis')->where('aktif', true)->orderBy('nama_dudi')->get();

        $jurusanId = ($selectedJurusan && Schema::hasTable('jurusan'))
            ? DB::table('jurusan')->where('nama_jurusan', $selectedJurusan)->value('id')
            : null;

        $komponenHeaders = $this->calculator->getKomponenHeaders($periodeAktif->id, $jurusanId, $selectedJurusan ?: null);

        // TANPA filter periode_pkl.nilai_dirilis = 1 agar Kepala Sekolah selalu bisa melihat nilai (PRD N5)
        $penempatanQuery = DB::table('penempatans')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->leftJoin('dudis', 'dudis.id', '=', 'penempatans.dudi_id')
            ->leftJoin('gurus', 'gurus.id', '=', 'siswas.guru_id')
            ->where('penempatans.periode_pkl_id', $periodeAktif->id)
            ->whereIn('penempatans.status', KepatuhanLogbookService::STATUS_DISETUJUI)
            ->select([
                'penempatans.id',
                'penempatans.siswa_id',
                'penempatans.periode_pkl_id',
                'siswas.nis',
                'siswas.nama as nama_siswa',
                'siswas.kelas',
                'siswas.jurusan',
                'siswas.jurusan as nama_jurusan',
                'dudis.nama_dudi as nama_mitra',
                'gurus.nama as nama_guru',
            ]);

        if ($selectedJurusan) {
            $penempatanQuery->where('siswas.jurusan', $selectedJurusan);
        }

        if ($selectedMitra) {
            $penempatanQuery->where('penempatans.dudi_id', $selectedMitra);
        }

        $penempatanList = $penempatanQuery
            ->orderBy('siswas.jurusan')
            ->orderBy('siswas.nama')
            ->get();

        $rekapData = $this->calculator->calculateBatch($penempatanList, $periodeAktif->id);

        return [
            $daftarPeriode,
            $periodeAktif,
            $jurusanList,
            $selectedJurusan,
            $selectedMitra,
            $mitraList,
            $komponenHeaders,
            $rekapData,
        ];
    }
}

<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UmpanBalikController extends Controller
{
    public function index(Request $request)
    {
        $daftarPeriode = DB::table('periode_pkl')
            ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'pengajuan' THEN 1 WHEN LOWER(status) = 'persiapan' THEN 2 WHEN LOWER(status) = 'penilaian' THEN 3 ELSE 4 END")
            ->orderByDesc('tanggal_mulai')
            ->get();

        $periodeAktif = $request->filled('periode_id')
            ? $daftarPeriode->firstWhere('id', (int) $request->periode_id)
            : $daftarPeriode->first();

        $jurusanList = Schema::hasTable('jurusan')
            ? DB::table('jurusan')->orderBy('nama_jurusan')->pluck('nama_jurusan')
            : DB::table('siswas')->whereNotNull('jurusan')->distinct()->orderBy('jurusan')->pluck('jurusan');

        $mitraList = DB::table('dudis')->orderBy('nama_dudi')->get();

        $selectedJenis   = $request->input('kategori', 'semua');
        $selectedStatus  = $request->input('status', 'semua');
        $selectedJurusan = $request->input('jurusan');
        $selectedMitra   = $request->filled('mitra_id') ? (int) $request->mitra_id : null;

        if (! $periodeAktif) {
            return view('kepsek.feedback', [
                'daftarPeriode'   => $daftarPeriode,
                'periodeAktif'    => null,
                'jurusanList'     => $jurusanList,
                'mitraList'       => $mitraList,
                'selectedJenis'   => $selectedJenis,
                'selectedStatus'  => $selectedStatus,
                'selectedJurusan' => $selectedJurusan,
                'selectedMitra'   => $selectedMitra,
                'umpanBalikList'  => collect(),
                'rekapPerMitra'   => collect(),
                'rekapPerJurusan' => collect(),
            ]);
        }

        $periodeId = $periodeAktif->id;

        // Dibatasi periode aktif/terpilih
        $baseQuery = DB::table('dudi_feedback')
            ->join('dudis', 'dudis.id', '=', 'dudi_feedback.dudi_id')
            ->leftJoin('siswas', 'siswas.id', '=', 'dudi_feedback.siswa_id')
            ->leftJoin('penempatans', function ($join) use ($periodeId) {
                $join->on('penempatans.siswa_id', '=', 'siswas.id')
                     ->where('penempatans.periode_pkl_id', '=', $periodeId);
            })
            ->where(function ($q) use ($periodeId, $periodeAktif) {
                $q->where('penempatans.periode_pkl_id', $periodeId)
                  ->orWhere(function ($sub) use ($periodeId, $periodeAktif) {
                      $sub->whereNull('dudi_feedback.siswa_id');
                      if (Schema::hasTable('dudi_kuotas')) {
                          $sub->whereExists(function ($ex) use ($periodeId) {
                              $ex->select(DB::raw(1))
                                 ->from('dudi_kuotas')
                                 ->whereColumn('dudi_kuotas.dudi_id', 'dudi_feedback.dudi_id')
                                 ->where('dudi_kuotas.periode_pkl_id', $periodeId);
                          });
                      } elseif ($periodeAktif->tanggal_mulai && $periodeAktif->tanggal_selesai) {
                          $sub->whereBetween('dudi_feedback.created_at', [
                              $periodeAktif->tanggal_mulai . ' 00:00:00',
                              $periodeAktif->tanggal_selesai . ' 23:59:59',
                          ]);
                      }
                  });
            });

        $listQuery = (clone $baseQuery)->select([
            'dudi_feedback.*',
            'dudis.nama_dudi as nama_mitra',
            'siswas.nama as nama_siswa',
            'siswas.nis',
            'siswas.jurusan as nama_jurusan',
            'penempatans.id as resolved_penempatan_id',
        ]);

        if ($selectedJenis && $selectedJenis !== 'semua') {
            if ($selectedJenis === 'masukan_sekolah') {
                $listQuery->whereRaw("LOWER(COALESCE(dudi_feedback.kategori, '')) IN ('masukan untuk sekolah', 'masukan sekolah', 'masukan_sekolah', 'masukan_untuk_sekolah')");
            } elseif ($selectedJenis === 'saran_perbaikan') {
                $listQuery->whereRaw("LOWER(COALESCE(dudi_feedback.kategori, '')) IN ('saran perbaikan', 'saran_perbaikan')");
            } else {
                $listQuery->whereRaw('LOWER(COALESCE(dudi_feedback.kategori, "")) = ?', [strtolower($selectedJenis)]);
            }
        }

        if ($selectedStatus && $selectedStatus !== 'semua') {
            $listQuery->whereRaw('LOWER(COALESCE(dudi_feedback.status, "")) = ?', [strtolower($selectedStatus)]);
        }

        if ($selectedJurusan) {
            $listQuery->where('siswas.jurusan', $selectedJurusan);
        }

        if ($selectedMitra) {
            $listQuery->where('dudis.id', $selectedMitra);
        }

        $umpanBalikList = $listQuery
            ->orderByRaw("CASE WHEN LOWER(COALESCE(dudi_feedback.status, '')) = 'baru' THEN 0 ELSE 1 END")
            ->orderByDesc('dudi_feedback.id')
            ->get();

        // Rekap per Mitra DUDI (PRD U6 - P2)
        $rekapPerMitra = (clone $baseQuery)
            ->select([
                'dudis.id as mitra_id',
                'dudis.nama_dudi as nama_mitra',
                DB::raw('COUNT(DISTINCT dudi_feedback.id) as total'),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) = 'apresiasi' THEN dudi_feedback.id END) as apresiasi"),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) IN ('saran perbaikan', 'saran_perbaikan') THEN dudi_feedback.id END) as saran_perbaikan"),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) = 'pelanggaran' THEN dudi_feedback.id END) as pelanggaran"),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) = 'pelanggaran' AND LOWER(COALESCE(dudi_feedback.tingkat, '')) = 'berat' THEN dudi_feedback.id END) as pelanggaran_berat"),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) IN ('masukan untuk sekolah', 'masukan sekolah', 'masukan_sekolah', 'masukan_untuk_sekolah') THEN dudi_feedback.id END) as masukan_sekolah"),
            ])
            ->groupBy('dudis.id', 'dudis.nama_dudi')
            ->orderBy('dudis.nama_dudi')
            ->get();

        // Rekap per Jurusan (PRD U6 - P2)
        $rekapPerJurusan = (clone $baseQuery)
            ->whereNotNull('siswas.jurusan')
            ->select([
                'siswas.jurusan as nama_jurusan',
                DB::raw('COUNT(DISTINCT dudi_feedback.id) as total'),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) = 'apresiasi' THEN dudi_feedback.id END) as apresiasi"),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) IN ('saran perbaikan', 'saran_perbaikan') THEN dudi_feedback.id END) as saran_perbaikan"),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) = 'pelanggaran' THEN dudi_feedback.id END) as pelanggaran"),
                DB::raw("COUNT(DISTINCT CASE WHEN LOWER(COALESCE(dudi_feedback.kategori, '')) = 'pelanggaran' AND LOWER(COALESCE(dudi_feedback.tingkat, '')) = 'berat' THEN dudi_feedback.id END) as pelanggaran_berat"),
            ])
            ->groupBy('siswas.jurusan')
            ->orderBy('siswas.jurusan')
            ->get();

        return view('kepsek.feedback', compact(
            'daftarPeriode',
            'periodeAktif',
            'jurusanList',
            'mitraList',
            'selectedJenis',
            'selectedStatus',
            'selectedJurusan',
            'selectedMitra',
            'umpanBalikList',
            'rekapPerMitra',
            'rekapPerJurusan'
        ));
    }

    /**
     * Menandai Apresiasi maupun Masukan untuk sekolah sebagai sudah dibaca (PRD 6.3).
     */
    public function markAsRead(Request $request, int $feedback)
    {
        $row = DB::table('dudi_feedback')->where('id', $feedback)->firstOrFail();

        $kategoriNorm = strtolower(trim((string) $row->kategori));
        $allowed = ['apresiasi', 'masukan untuk sekolah', 'masukan sekolah', 'masukan_sekolah', 'masukan_untuk_sekolah'];

        if (! in_array($kategoriNorm, $allowed, true)) {
            return back()->with('error', 'Kategori umpan balik ini memerlukan tindak lanjut guru pembimbing.');
        }

        $targetStatus = 'sudah_dibaca';
        try {
            $col = DB::selectOne("SHOW COLUMNS FROM `dudi_feedback` LIKE 'status'");
            if ($col && isset($col->Type) && ! str_contains($col->Type, "'sudah_dibaca'")) {
                $targetStatus = 'selesai';
            }
        } catch (\Throwable $e) {
            // Abaikan
        }

        $updatePayload = [
            'status'     => $targetStatus,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('dudi_feedback', 'ditindaklanjuti_oleh')) {
            $updatePayload['ditindaklanjuti_oleh'] = $request->user()->id;
        }

        DB::table('dudi_feedback')->where('id', $feedback)->update($updatePayload);

        return back()->with('status', 'Umpan balik berhasil ditandai sudah dibaca.');
    }
}

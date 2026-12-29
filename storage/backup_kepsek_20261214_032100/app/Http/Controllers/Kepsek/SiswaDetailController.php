<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\DudiFeedback;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\Siswa;
use App\Services\PenilaianFinalCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SiswaDetailController extends Controller
{
    public function __construct(
        protected PenilaianFinalCalculator $calculator
    ) {}

    /**
     * Menampilkan detail siswa PKL beserta riwayat penempatan, logbook, kehadiran/kondisi,
     * kunjungan monitoring guru (termasuk catatan internal - PRD K5), umpan balik,
     * dan nilai akhir berbobot tanpa menunggu rilis (PRD N5).
     */
    public function show(Request $request, int $siswa)
    {
        $daftarPeriode = DB::table('periode_pkl')
            ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'pengajuan' THEN 1 WHEN LOWER(status) = 'persiapan' THEN 2 WHEN LOWER(status) = 'penilaian' THEN 3 ELSE 4 END")
            ->orderByDesc('tanggal_mulai')
            ->get();

        $periodeAktif = $request->filled('periode_id')
            ? $daftarPeriode->firstWhere('id', (int) $request->periode_id)
            : $daftarPeriode->first();

        $siswaModel = Siswa::with(['user', 'guru.user', 'dudi'])->findOrFail($siswa);

        $penempatanQuery = Penempatan::with(['dudi', 'histories.user', 'histories.dudiSebelum', 'histories.dudiSesudah'])
            ->where('siswa_id', $siswaModel->id);

        if ($request->filled('penempatan_id')) {
            $penempatan = (clone $penempatanQuery)->where('id', (int) $request->penempatan_id)->first();
        } elseif ($periodeAktif) {
            $penempatan = (clone $penempatanQuery)->where('periode_pkl_id', $periodeAktif->id)->first()
                ?? (clone $penempatanQuery)->latest('id')->first();
        } else {
            $penempatan = (clone $penempatanQuery)->latest('id')->first();
        }

        if ($penempatan && (! $periodeAktif || (int) $periodeAktif->id !== (int) $penempatan->periode_pkl_id)) {
            $periodeAktif = $daftarPeriode->firstWhere('id', (int) $penempatan->periode_pkl_id) ?? $periodeAktif;
        }

        // Logbook periode ini
        $jurnalsQuery = Jurnal::where('siswa_id', $siswaModel->id)
            ->where(function ($q) {
                $q->where('is_draft', false)->orWhereNull('is_draft');
            })
            ->whereRaw("LOWER(COALESCE(status, '')) != 'draf'")
            ->orderByDesc('tanggal');

        if ($periodeAktif && $periodeAktif->tanggal_mulai && $periodeAktif->tanggal_selesai) {
            $jurnalsQuery->whereBetween('tanggal', [$periodeAktif->tanggal_mulai, $periodeAktif->tanggal_selesai]);
        }
        $jurnals = $jurnalsQuery->get();

        // Kehadiran & Kondisi periode ini
        $absensisQuery = Absensi::where('siswa_id', $siswaModel->id)->orderByDesc('tanggal');
        if ($periodeAktif && $periodeAktif->tanggal_mulai && $periodeAktif->tanggal_selesai) {
            $absensisQuery->whereBetween('tanggal', [$periodeAktif->tanggal_mulai, $periodeAktif->tanggal_selesai]);
        }
        $absensis = $absensisQuery->get();

        // Catatan Kunjungan Monitoring Guru TERMASUK catatan internal (PRD K3, K5 - Saran #4)
        $kunjungans = collect();
        if (Schema::hasTable('kunjungan_monitorings')) {
            $kunjungansQuery = DB::table('kunjungan_monitorings')
                ->leftJoin('gurus', 'gurus.id', '=', 'kunjungan_monitorings.guru_id')
                ->where('kunjungan_monitorings.siswa_id', $siswaModel->id)
                ->select([
                    'kunjungan_monitorings.*',
                    'gurus.nama as nama_guru',
                ])
                ->orderByDesc('kunjungan_monitorings.tanggal')
                ->orderByDesc('kunjungan_monitorings.id');

            if ($periodeAktif && $periodeAktif->tanggal_mulai && $periodeAktif->tanggal_selesai) {
                $kunjungansQuery->whereBetween('kunjungan_monitorings.tanggal', [$periodeAktif->tanggal_mulai, $periodeAktif->tanggal_selesai]);
            }

            $kunjungans = $kunjungansQuery->get();
        }

        // Umpan Balik DUDI
        $feedbacks = DudiFeedback::with('dudi')
            ->where('siswa_id', $siswaModel->id)
            ->orderByDesc('id')
            ->get();

        // Penilaian Akhir Berbobot tanpa menunggu rilis (PRD N5 - Saran #1)
        $penilaianFinal = null;
        if ($penempatan) {
            $penilaianFinal = $this->calculator->calculateForPenempatan((object) [
                'id'                => $penempatan->id,
                'siswa_id'          => $siswaModel->id,
                'periode_pkl_id'    => $penempatan->periode_pkl_id,
                'nilai_terkunci_at' => $penempatan->nilai_terkunci_at ?? null,
            ]);
        } elseif ($periodeAktif) {
            $penilaianFinal = $this->calculator->calculateForPenempatan((object) [
                'id'                => 0,
                'siswa_id'          => $siswaModel->id,
                'periode_pkl_id'    => $periodeAktif->id,
                'nilai_terkunci_at' => null,
            ]);
        }

        return view('kepsek.siswa', [
            'daftarPeriode'  => $daftarPeriode,
            'periodeAktif'   => $periodeAktif,
            'siswa'          => $siswaModel,
            'penempatan'     => $penempatan,
            'jurnals'        => $jurnals,
            'absensis'       => $absensis,
            'kunjungans'     => $kunjungans,
            'feedbacks'      => $feedbacks,
            'penilaianFinal' => $penilaianFinal,
        ]);
    }
}

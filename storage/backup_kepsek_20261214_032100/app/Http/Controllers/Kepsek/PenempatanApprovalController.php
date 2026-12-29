<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Services\KepatuhanLogbookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PenempatanApprovalController extends Controller
{
    public const STATUS_MENUNGGU_KEPSEK = ['menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek'];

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

        $selectedJurusan = $request->input('jurusan');
        $statusFilter = $request->input('status', 'menunggu_persetujuan');

        $stats = ['total' => 0, 'disetujui' => 0, 'menunggu' => 0];
        $penempatanList = collect();
        $riwayatAudit = collect();

        if ($periodeAktif) {
            $baseStats = DB::table('penempatans')
                ->where('periode_pkl_id', $periodeAktif->id)
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            $stats['total'] = $baseStats->sum();
            $stats['disetujui'] = collect(KepatuhanLogbookService::STATUS_DISETUJUI)->sum(fn ($s) => $baseStats[$s] ?? 0);
            $stats['menunggu'] = collect(self::STATUS_MENUNGGU_KEPSEK)->sum(fn ($s) => $baseStats[$s] ?? 0);

            $query = DB::table('penempatans')
                ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
                ->leftJoin('dudis', 'dudis.id', '=', 'penempatans.dudi_id')
                ->leftJoin('gurus', 'gurus.id', '=', 'siswas.guru_id')
                ->where('penempatans.periode_pkl_id', $periodeAktif->id)
                ->select([
                    'penempatans.id',
                    'penempatans.status',
                    'penempatans.dudi_id',
                    'penempatans.disetujui_pada',
                    'penempatans.catatan_dudi',
                    'penempatans.alasan_perubahan',
                    'siswas.id as siswa_id',
                    'siswas.guru_id',
                    'siswas.nis',
                    'siswas.kelas',
                    'siswas.nama as nama_siswa',
                    'siswas.jurusan as nama_jurusan',
                    'dudis.nama_dudi as nama_mitra',
                    'dudis.alamat as alamat_mitra',
                    'dudis.pimpinan as nama_pimpinan_dudi',
                    'gurus.nama as nama_guru',
                ]);

            if ($selectedJurusan) {
                $query->where('siswas.jurusan', $selectedJurusan);
            }

            if ($statusFilter && $statusFilter !== 'semua') {
                if ($statusFilter === 'disetujui') {
                    $query->whereIn('penempatans.status', KepatuhanLogbookService::STATUS_DISETUJUI);
                } elseif (in_array($statusFilter, ['menunggu_persetujuan', 'menunggu_kepsek'], true)) {
                    $query->whereIn('penempatans.status', self::STATUS_MENUNGGU_KEPSEK);
                } else {
                    $query->where('penempatans.status', $statusFilter);
                }
            }

            $penempatanList = $query->orderBy('siswas.jurusan')->orderBy('siswas.nama')->get();

            if (Schema::hasTable('penempatan_histories')) {
                $riwayatAudit = DB::table('penempatan_histories')
                    ->join('penempatans', 'penempatans.id', '=', 'penempatan_histories.penempatan_id')
                    ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
                    ->leftJoin('users', 'users.id', '=', 'penempatan_histories.user_id')
                    ->where('penempatans.periode_pkl_id', $periodeAktif->id)
                    ->select([
                        'penempatan_histories.*',
                        'siswas.nama as nama_siswa',
                        'users.name as nama_aktor',
                    ])
                    ->orderByDesc('penempatan_histories.id')
                    ->limit(15)
                    ->get();
            }
        }

        $siapDisetujuiCount = $penempatanList
            ->filter(fn ($p) => in_array($p->status, self::STATUS_MENUNGGU_KEPSEK, true) && ! empty($p->guru_id))
            ->count();

        return view('kepsek.penempatan', compact(
            'daftarPeriode',
            'periodeAktif',
            'jurusanList',
            'selectedJurusan',
            'statusFilter',
            'stats',
            'penempatanList',
            'riwayatAudit',
            'siapDisetujuiCount'
        ));
    }

    /**
     * Endpoint kompatibel untuk persetujuan tunggal maupun massal (`action=single` atau `action=all`).
     */
    public function setujui(Request $request)
    {
        if ($request->input('action') === 'single' && $request->filled('penempatan_id')) {
            return $this->approveSingle($request, (int) $request->input('penempatan_id'));
        }

        return $this->approveBulk($request);
    }

    /**
     * Menyetujui satu penempatan (PRD T6): wajib menunggu kepsek dan guru pembimbing sudah ditetapkan.
     */
    public function approveSingle(Request $request, int $penempatanId)
    {
        $penempatan = DB::table('penempatans')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->where('penempatans.id', $penempatanId)
            ->select('penempatans.*', 'siswas.guru_id')
            ->firstOrFail();

        if (! in_array($penempatan->status, self::STATUS_MENUNGGU_KEPSEK, true)) {
            return back()->with('error', 'Penempatan ini tidak berada pada status menunggu persetujuan Kepala Sekolah.');
        }

        if (empty($penempatan->guru_id)) {
            return back()->with('error', 'Penempatan tidak dapat disetujui karena guru pembimbing belum ditetapkan.');
        }

        $targetStatus = $this->resolveEnumStatus('penempatans', 'status', ['disetujui', 'disetujui_kepsek', 'disetujui_dan_terkunci'], 'disetujui');

        DB::transaction(function () use ($penempatan, $targetStatus, $request) {
            DB::table('penempatans')
                ->where('id', $penempatan->id)
                ->update([
                    'status'         => $targetStatus,
                    'disetujui_pada' => now(),
                    'updated_at'     => now(),
                ]);

            $this->recordHistory(
                $penempatan->id,
                $request->user()->id,
                'setujui_kepsek',
                $penempatan->dudi_id,
                $penempatan->dudi_id,
                $penempatan->status,
                $targetStatus,
                'Disetujui dan dikunci oleh Kepala Sekolah'
            );
        });

        return back()->with('status', 'Penempatan siswa berhasil disahkan dan dikunci.');
    }

    /**
     * Menyetujui massal penempatan siap sah (dengan filter jurusan opsional).
     */
    public function approveBulk(Request $request)
    {
        $periodeId = $request->input('periode_id');
        if (! $periodeId) {
            $periodeId = DB::table('periode_pkl')
                ->orderByRaw("CASE WHEN LOWER(status) = 'berjalan' THEN 0 WHEN LOWER(status) = 'pengajuan' THEN 1 ELSE 2 END")
                ->orderByDesc('tanggal_mulai')
                ->value('id');
        }

        if (! $periodeId) {
            return back()->with('error', 'Periode PKL aktif tidak ditemukan.');
        }

        $query = DB::table('penempatans')
            ->join('siswas', 'siswas.id', '=', 'penempatans.siswa_id')
            ->where('penempatans.periode_pkl_id', (int) $periodeId)
            ->whereIn('penempatans.status', self::STATUS_MENUNGGU_KEPSEK)
            ->whereNotNull('siswas.guru_id');

        if ($request->filled('jurusan')) {
            $query->where('siswas.jurusan', $request->jurusan);
        }

        $targets = $query->select('penempatans.*')->get();

        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada data penempatan memenuhi syarat (memiliki guru pembimbing) yang dapat disahkan.');
        }

        $targetStatus = $this->resolveEnumStatus('penempatans', 'status', ['disetujui', 'disetujui_kepsek', 'disetujui_dan_terkunci'], 'disetujui');
        $userId = $request->user()->id;

        DB::transaction(function () use ($targets, $targetStatus, $userId) {
            foreach ($targets as $item) {
                DB::table('penempatans')
                    ->where('id', $item->id)
                    ->update([
                        'status'         => $targetStatus,
                        'disetujui_pada' => now(),
                        'updated_at'     => now(),
                    ]);

                $this->recordHistory(
                    $item->id,
                    $userId,
                    'setujui_massal_kepsek',
                    $item->dudi_id,
                    $item->dudi_id,
                    $item->status,
                    $targetStatus,
                    'Pengesahan massal oleh Kepala Sekolah'
                );
            }
        });

        $labelJurusan = $request->filled('jurusan') ? ' jurusan ' . $request->jurusan : '';
        return back()->with('status', $targets->count() . ' penempatan siswa' . $labelJurusan . ' berhasil disahkan dan dikunci.');
    }

    /**
     * Mengembalikan penempatan ke Admin PKL dengan alasan wajib (Saran #5 & PRD 6.1).
     */
    public function returnWithReason(Request $request, int $penempatanId)
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan pengembalian penempatan wajib diisi.',
            'alasan.min'      => 'Alasan pengembalian minimal 10 karakter.',
        ]);

        $penempatan = DB::table('penempatans')->where('id', $penempatanId)->firstOrFail();

        if (! in_array($penempatan->status, self::STATUS_MENUNGGU_KEPSEK, true)) {
            return back()->with('error', 'Hanya penempatan berstatus menunggu persetujuan Kepala Sekolah yang dapat dikembalikan.');
        }

        $returnStatus = $this->resolveEnumStatus('penempatans', 'status', ['belum_ditempatkan', 'dikembalikan_kepsek', 'ditolak_kepsek'], 'belum_ditempatkan');

        DB::transaction(function () use ($penempatan, $returnStatus, $validated, $request) {
            DB::table('penempatans')
                ->where('id', $penempatan->id)
                ->update([
                    'status'           => $returnStatus,
                    'alasan_perubahan' => $validated['alasan'],
                    'updated_at'       => now(),
                ]);

            $this->recordHistory(
                $penempatan->id,
                $request->user()->id,
                'kembalikan_kepsek',
                $penempatan->dudi_id,
                $penempatan->dudi_id,
                $penempatan->status,
                $returnStatus,
                $validated['alasan']
            );
        });

        return back()->with('status', 'Penempatan berhasil dikembalikan ke Admin PKL beserta alasan pengembalian.');
    }

    private function resolveEnumStatus(string $table, string $column, array $candidates, string $fallback): string
    {
        try {
            $col = DB::selectOne("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
            if ($col && isset($col->Type) && str_starts_with(strtolower($col->Type), 'enum(')) {
                foreach ($candidates as $candidate) {
                    if (str_contains($col->Type, "'" . $candidate . "'")) {
                        return $candidate;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan
        }

        return $fallback;
    }

    private function recordHistory(
        int $penempatanId,
        int $userId,
        string $aksi,
        ?int $dudiSebelum,
        ?int $dudiSesudah,
        ?string $statusSebelum,
        ?string $statusSesudah,
        string $alasan
    ): void {
        if (! Schema::hasTable('penempatan_histories')) {
            return;
        }

        DB::table('penempatan_histories')->insert([
            'penempatan_id'   => $penempatanId,
            'user_id'         => $userId,
            'aksi'            => $aksi,
            'dudi_sebelum_id' => $dudiSebelum,
            'dudi_sesudah_id' => $dudiSesudah,
            'status_sebelum'  => $statusSebelum,
            'status_sesudah'  => $statusSesudah,
            'alasan'          => $alasan,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }
}

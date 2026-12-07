<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $schoolId = DB::table('sekolahs')->where('npsn', '10403982')->value('id');

        if ($schoolId === null) {
            $schoolId = DB::table('sekolahs')->insertGetId([
                'nama_sekolah' => 'SMK Negeri 1 Batam',
                'npsn' => '10403982',
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($this->schoolOwnedTables() as $tableName) {
            $query = DB::table($tableName)->whereNull('sekolah_id');

            if ($tableName === 'users') {
                $query->where('peran', '<>', 'pembimbing_dudi');
            }

            $query->update(['sekolah_id' => $schoolId]);
        }

        DB::table('dudis')
            ->whereNull('dibuat_oleh_sekolah_id')
            ->update(['dibuat_oleh_sekolah_id' => $schoolId]);

        $periodIds = DB::table('periode_pkl')
            ->where('status', 'pengajuan')
            ->pluck('id');

        if ($periodIds->isNotEmpty()) {
            DB::table('dudis')
                ->where('aktif', true)
                ->orderBy('id')
                ->chunkById(500, function ($dudis) use ($periodIds, $schoolId, $now): void {
                    $quotaRows = [];

                    foreach ($dudis as $dudi) {
                        foreach ($periodIds as $periodId) {
                            $quotaRows[] = [
                                'sekolah_id' => $schoolId,
                                'dudi_id' => $dudi->id,
                                'periode_pkl_id' => $periodId,
                                'kuota' => $dudi->kuota,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }

                    foreach (array_chunk($quotaRows, 500) as $quotaChunk) {
                        DB::table('dudi_kuotas')->insertOrIgnore($quotaChunk);
                    }
                });
        }

        DB::table('dudis')->orderBy('id')->chunkById(500, function ($dudis): void {
            foreach ($dudis as $dudi) {
                DB::table('dudis')->where('id', $dudi->id)->update([
                    'nama_normalisasi' => $this->normalizeName($dudi->nama_dudi),
                ]);
            }
        });

        DB::table('penempatans')
            ->select('sekolah_id', 'dudi_id')
            ->selectRaw('MIN(created_at) as kemitraan_terbentuk_pada')
            ->whereNotNull('sekolah_id')
            ->groupBy('sekolah_id', 'dudi_id')
            ->orderBy('sekolah_id')
            ->orderBy('dudi_id')
            ->cursor()
            ->each(function (object $placement) use ($now): void {
                DB::table('dudi_sekolah')->insertOrIgnore([
                    'sekolah_id' => $placement->sekolah_id,
                    'dudi_id' => $placement->dudi_id,
                    'status' => 'aktif',
                    'tanggal' => $placement->kemitraan_terbentuk_pada === null
                        ? $now->toDateString()
                        : substr($placement->kemitraan_terbentuk_pada, 0, 10),
                    'dibuat_oleh' => $placement->sekolah_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        DB::table('dudi_sekolah')->delete();
        DB::table('dudis')->update([
            'dibuat_oleh_sekolah_id' => null,
            'nama_normalisasi' => null,
        ]);

        foreach ($this->schoolOwnedTables() as $tableName) {
            DB::table($tableName)->update(['sekolah_id' => null]);
        }

        DB::table('sekolahs')->where('npsn', '10403982')->delete();
    }

    /**
     * @return list<string>
     */
    private function schoolOwnedTables(): array
    {
        return [
            'users',
            'jurusan',
            'periode_pkl',
            'gurus',
            'siswas',
            'orang_tuas',
            'pilihan_mitras',
            'penempatans',
            'absensis',
            'jurnals',
            'penilaians',
            'rubrik_penilaians',
            'kunjungan_monitorings',
            'pemberitahuan',
            'sertifikat_dudi',
            'dudi_kuotas',
            'dudi_feedback',
            'dudi_partnership_requests',
            'dudi_cancellation_requests',
        ];
    }

    private function normalizeName(string $name): string
    {
        $normalizedName = mb_strtolower($name);
        $normalizedName = preg_replace('/[^\pL\pN\s]/u', '', $normalizedName) ?? '';
        $normalizedName = preg_replace('/\s+/u', ' ', trim($normalizedName)) ?? '';

        return preg_replace('/^(pt|cv)\s+/u', '', $normalizedName) ?? $normalizedName;
    }
};

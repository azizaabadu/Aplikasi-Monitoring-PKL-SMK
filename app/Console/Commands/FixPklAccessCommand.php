<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixPklAccessCommand extends Command
{
    protected $signature = 'pkl:fix-access';
    protected $description = 'Audit dan normalisasi kolom peran, aktif, sekolah_id pada users serta koordinat dudis';

    public function handle(): int
    {
        if (!Schema::hasTable('users')) {
            $this->error("Tabel 'users' tidak ditemukan.");
            return self::FAILURE;
        }

        $users = DB::table('users')->select('id', 'name', 'username', 'peran', 'aktif', 'sekolah_id')->get();
        $fixed = 0;

        foreach ($users as $user) {
            $cleanPeran = strtolower(trim((string) $user->peran));
            $updates = [];

            if ($cleanPeran !== (string) $user->peran) {
                $updates['peran'] = $cleanPeran;
            }
            if ($user->aktif === null) {
                $updates['aktif'] = 1;
            }

            if (!empty($updates)) {
                DB::table('users')->where('id', $user->id)->update($updates);
                $fixed++;
            }
        }

        $this->info("Selesai memeriksa {$users->count()} akun ({$fixed} akun dinormalisasi).");
        $this->table(
            ['ID', 'Nama', 'Username', 'Peran', 'Aktif', 'Sekolah ID'],
            $users->map(fn ($u) => [
                $u->id,
                $u->name,
                $u->username,
                strtolower(trim((string) $u->peran)),
                $u->aktif ?? 1,
                $u->sekolah_id ?? 'NULL (Waspada 403!)',
            ])->toArray()
        );

        if (Schema::hasTable('periodes')) {
            $periodes = DB::table('periodes')->get();
            $this->info('Daftar Periode PKL:');
            $this->table(
                ['ID', 'Nama/Tahun', 'Sekolah ID'],
                $periodes->map(fn ($p) => [
                    $p->id,
                    $p->nama ?? $p->tahun_ajaran ?? ('Periode #' . $p->id),
                    $p->sekolah_id ?? '-',
                ])->toArray()
            );
        }

        if (Schema::hasTable('dudis')) {
            $hasLat = Schema::hasColumn('dudis', 'latitude');
            $hasLng = Schema::hasColumn('dudis', 'longitude');
            $this->info('Tabel [dudis]: latitude=' . ($hasLat ? 'ADA' : 'TIDAK ADA') . ', longitude=' . ($hasLng ? 'ADA' : 'TIDAK ADA'));
        }

        return self::SUCCESS;
    }
}

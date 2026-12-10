<?php

namespace Database\Seeders;

use App\Models\KunjunganMonitoring;
use App\Models\Siswa;
use Illuminate\Database\Seeder;

class KunjunganMonitoringSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Siswa::query()
            ->whereNotNull('guru_id')
            ->whereHas('penempatans', fn ($query) => $query->where('status', 'disetujui'))
            ->with(['penempatans' => fn ($query) => $query->where('status', 'disetujui')->latest()])
            ->each(function (Siswa $siswa): void {
                $penempatan = $siswa->penempatans->first();

                if ($penempatan === null) {
                    return;
                }

                KunjunganMonitoring::factory()->create([
                    'guru_id' => $siswa->guru_id,
                    'siswa_id' => $siswa->id,
                    'dudi_id' => $penempatan->dudi_id,
                    'sekolah_id' => $siswa->sekolah_id,
                ]);
            });
    }
}

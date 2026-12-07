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
            ->whereNotNull('dudi_id')
            ->each(function (Siswa $siswa): void {
                KunjunganMonitoring::factory()->create([
                    'guru_id' => $siswa->guru_id,
                    'siswa_id' => $siswa->id,
                    'dudi_id' => $siswa->dudi_id,
                    'sekolah_id' => $siswa->sekolah_id,
                ]);
            });
    }
}

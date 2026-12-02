<?php

namespace Database\Factories;

use App\Models\Guru;
use App\Models\KunjunganMonitoring;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KunjunganMonitoring>
 */
class KunjunganMonitoringFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guru_id' => Guru::factory(),
            'siswa_id' => Siswa::factory(),
            'dudi_id' => null,
            'tanggal' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'kondisi_siswa' => fake()->paragraph(),
            'kondisi_tempat' => fake()->paragraph(),
            'tindak_lanjut' => fake()->sentence(),
            'internal' => false,
        ];
    }
}

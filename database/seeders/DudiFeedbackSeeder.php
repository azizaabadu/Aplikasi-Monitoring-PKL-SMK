<?php

namespace Database\Seeders;

use App\Models\DudiFeedback;
use App\Models\Sekolah;
use Illuminate\Database\Seeder;

class DudiFeedbackSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sekolahId = Sekolah::query()->where('npsn', '10403982')->value('id');

        DudiFeedback::factory()->count(10)->create(['sekolah_id' => $sekolahId]);
    }
}

<?php

namespace Database\Factories;

use App\Models\ParentConversation;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParentConversation>
 */
class ParentConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'siswa_id' => Siswa::factory(),
            'orang_tua_id' => User::factory()->state(['peran' => 'orang_tua']),
            'penerima_id' => User::factory()->state(['peran' => 'guru']),
            'peran_penerima' => 'guru',
        ];
    }
}

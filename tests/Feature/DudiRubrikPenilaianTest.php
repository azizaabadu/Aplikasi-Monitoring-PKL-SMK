<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Penempatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DudiRubrikPenilaianTest extends TestCase
{
    use RefreshDatabase;

    public function test_dudi_can_see_rubric_meanings_for_each_score_component(): void
    {
        $dudi = Dudi::factory()->create();
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($user);
        Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.penilaian'))
            ->assertOk()
            ->assertSee('Panduan nilai teknis')
            ->assertSee('Menguasai tugas secara mandiri, akurat, dan konsisten.')
            ->assertSee('Panduan nilai nonteknis')
            ->assertSee('Menunjukkan sikap profesional, proaktif, dan konsisten menjadi teladan.');
    }
}

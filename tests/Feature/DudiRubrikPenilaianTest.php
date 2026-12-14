<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Penempatan;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DudiRubrikPenilaianTest extends TestCase
{
    use RefreshDatabase;

    public function test_dudi_can_see_rubric_meanings_for_each_score_component(): void
    {
        $dudi = Dudi::factory()->create();
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $schoolId = (int) app(TenantContext::class)->sekolahId();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolId])->save();
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $schoolId,
        ]);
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

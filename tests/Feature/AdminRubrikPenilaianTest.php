<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRubrikPenilaianTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_default_rubrics_for_each_component(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.rubrik-penilaian'))
            ->assertOk()
            ->assertSee('Nilai teknis')
            ->assertSee('Nilai nonteknis')
            ->assertSee('Menguasai tugas secara mandiri, akurat, dan konsisten.')
            ->assertDontSee('href="'.route('admin.rubrik-penilaian').'"', false);
    }

    public function test_admin_can_open_rubric_guide_from_recap_card(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $rubricUrl = route('admin.rubrik-penilaian');

        $this->actingAs($admin)
            ->get(route('admin.rekapitulasi-nilai'))
            ->assertOk()
            ->assertSee('Panduan Penilaian DUDI')
            ->assertSee('href="'.$rubricUrl.'"', false);
    }

    public function test_admin_can_update_component_ranges_and_meanings(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $response = $this->actingAs($admin)
            ->put(route('admin.rubrik-penilaian.update'), $this->validRubricPayload());

        $response->assertRedirect(route('admin.rubrik-penilaian'));
        $response->assertSessionHas('status', 'Rubrik penilaian berhasil diperbarui.');
        $this->assertDatabaseHas('rubrik_penilaians', [
            'komponen' => 'nilai_teknis',
            'nilai_min' => 0,
            'nilai_max' => 49,
            'deskripsi' => 'Perlu pendampingan langsung.',
        ]);
        $this->assertDatabaseHas('rubrik_penilaians', [
            'komponen' => 'nilai_non_teknis',
            'nilai_min' => 90,
            'nilai_max' => 100,
            'deskripsi' => 'Menjadi teladan.',
        ]);
    }

    public function test_admin_cannot_save_gapped_ranges(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $payload = $this->validRubricPayload();
        $payload['rubrik']['nilai_teknis'][0]['nilai_min'] = 1;

        $response = $this->actingAs($admin)
            ->from(route('admin.rubrik-penilaian'))
            ->put(route('admin.rubrik-penilaian.update'), $payload);

        $response->assertRedirect(route('admin.rubrik-penilaian'));
        $response->assertSessionHasErrors('rubrik.nilai_teknis');
        $this->assertDatabaseHas('rubrik_penilaians', [
            'komponen' => 'nilai_teknis',
            'nilai_min' => 0,
            'nilai_max' => 59,
        ]);
        $this->assertDatabaseMissing('rubrik_penilaians', [
            'komponen' => 'nilai_teknis',
            'deskripsi' => 'Perlu pendampingan langsung.',
        ]);
    }

    public function test_admin_cannot_save_overlapping_ranges(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $payload = $this->validRubricPayload();
        $payload['rubrik']['nilai_teknis'][1]['nilai_min'] = 40;

        $this->actingAs($admin)
            ->from(route('admin.rubrik-penilaian'))
            ->put(route('admin.rubrik-penilaian.update'), $payload)
            ->assertRedirect(route('admin.rubrik-penilaian'))
            ->assertSessionHasErrors('rubrik.nilai_teknis');

        $this->assertDatabaseHas('rubrik_penilaians', [
            'komponen' => 'nilai_teknis',
            'nilai_min' => 0,
            'nilai_max' => 59,
        ]);
    }

    public function test_non_admin_cannot_update_rubrics(): void
    {
        $user = User::factory()->create(['peran' => 'guru']);

        $this->actingAs($user)
            ->put(route('admin.rubrik-penilaian.update'), $this->validRubricPayload())
            ->assertForbidden();

        $this->assertDatabaseHas('rubrik_penilaians', [
            'komponen' => 'nilai_teknis',
            'nilai_min' => 0,
            'nilai_max' => 59,
        ]);
    }

    /**
     * @return array{rubrik: array<string, array<int, array{nilai_min: int, nilai_max: int, deskripsi: string}>>}
     */
    private function validRubricPayload(): array
    {
        return [
            'rubrik' => [
                'nilai_teknis' => [
                    ['nilai_min' => 0, 'nilai_max' => 49, 'deskripsi' => 'Perlu pendampingan langsung.'],
                    ['nilai_min' => 50, 'nilai_max' => 69, 'deskripsi' => 'Mengerjakan tugas dasar.'],
                    ['nilai_min' => 70, 'nilai_max' => 89, 'deskripsi' => 'Mengerjakan tugas dengan baik.'],
                    ['nilai_min' => 90, 'nilai_max' => 100, 'deskripsi' => 'Bekerja secara mandiri.'],
                ],
                'nilai_non_teknis' => [
                    ['nilai_min' => 0, 'nilai_max' => 49, 'deskripsi' => 'Perlu pembinaan disiplin.'],
                    ['nilai_min' => 50, 'nilai_max' => 69, 'deskripsi' => 'Sikap kerja cukup.'],
                    ['nilai_min' => 70, 'nilai_max' => 89, 'deskripsi' => 'Sikap kerja baik.'],
                    ['nilai_min' => 90, 'nilai_max' => 100, 'deskripsi' => 'Menjadi teladan.'],
                ],
            ],
        ];
    }
}

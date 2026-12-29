<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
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
            ->assertSee('0–59')
            ->assertSee('60–74')
            ->assertSee('75–89')
            ->assertSee('90–100')
            ->assertSee('Menguasai tugas secara mandiri, akurat, dan konsisten.');
    }

    public function test_recap_has_a_card_linking_to_the_rubric_guide(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.rekapitulasi-nilai'))
            ->assertOk()
            ->assertSee('Panduan Penilaian')
            ->assertSee('href="'.route('admin.rubrik-penilaian').'"', false);
    }

    public function test_approved_student_appears_once_in_the_selected_period_recap(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $student = User::factory()->create(['peran' => 'siswa']);
        $siswa = Siswa::factory()->create([
            'user_id' => $student->id,
            'nama' => 'Siswa Rekap Tunggal',
        ]);
        $periode = PeriodePkl::factory()->create(['status' => 'berjalan']);
        $dudi = Dudi::factory()->create();
        Penempatan::factory()->create([
            'siswa_id' => $siswa->id,
            'periode_pkl_id' => $periode->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.rekapitulasi-nilai', ['periode_id' => $periode->id]));
        $html = (string) $response->getContent();

        $response->assertOk()
            ->assertSee('Nilai Siswa · '.$periode->tahun_ajaran)
            ->assertSee('Siswa Rekap Tunggal');

        $this->assertSame(1, substr_count($html, 'Siswa Rekap Tunggal'));
    }

    public function test_rubrik_page_is_not_listed_in_admin_navigation(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.rubrik-penilaian'))
            ->assertOk()
            ->assertDontSee('href="'.route('admin.rubrik-penilaian').'"', false);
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

<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodePklTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_attendance_day_limits(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $school = $this->school('Periode Batas', '761003');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $school->id]);
        $period = PeriodePkl::factory()->create(['sekolah_id' => $school->id]);

        $this->actingAs($admin)
            ->patchJson(route('admin.periode-pkl.update', $period), [
                'batas_hari_tidak_isi' => 5,
                'batas_hari_isi_mundur' => 7,
            ])->assertOk()
            ->assertJsonPath('batas_hari_tidak_isi', 5)
            ->assertJsonPath('batas_hari_isi_mundur', 7);

        $this->assertDatabaseHas('periode_pkl', [
            'id' => $period->id,
            'batas_hari_tidak_isi' => 5,
            'batas_hari_isi_mundur' => 7,
        ]);
    }

    public function test_admin_period_index_and_show_count_only_its_school_quotas(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $schoolA = $this->school('Periode A', '761001');
        $schoolB = $this->school('Periode B', '761002');
        $adminA = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $dudi = Dudi::factory()->create();
        $periodA = PeriodePkl::factory()->create(['sekolah_id' => $schoolA->id]);
        $periodB = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);
        DudiKuota::factory()->create([
            'sekolah_id' => $schoolA->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $periodA->id,
        ]);
        DudiKuota::factory()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $periodB->id,
        ]);

        $this->actingAs($adminA)
            ->getJson(route('admin.periode-pkl.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $periodA->id)
            ->assertJsonPath('data.0.kuotas_count', 1);

        $this->getJson(route('admin.periode-pkl.show', $periodA))
            ->assertOk()
            ->assertJsonPath('kuotas_count', 1);

        $this->getJson(route('admin.periode-pkl.show', $periodB))->assertNotFound();
    }

    private function school(string $name, string $npsn): Sekolah
    {
        return Sekolah::query()->create([
            'nama_sekolah' => $name,
            'npsn' => $npsn,
            'aktif' => true,
        ]);
    }
}

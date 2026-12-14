<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlacementApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_placement_moves_from_admin_to_dudi_to_principal_and_appears_on_role_dashboards(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $schoolA = $this->school('Sekolah Alur PKL', '762001');
        $schoolB = $this->school('Sekolah Pembanding', '762002');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $principal = User::factory()->create(['peran' => 'kepala_sekolah', 'sekolah_id' => $schoolA->id]);
        $teacherUser = User::factory()->create(['peran' => 'guru', 'sekolah_id' => $schoolA->id]);
        $teacher = Guru::query()->create([
            'user_id' => $teacherUser->id,
            'nama' => 'Guru Alur Uji',
            'nip' => 'NIP-ALUR-762001',
            'sekolah_id' => $schoolA->id,
        ]);
        $studentUser = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolA->id]);
        $student = Siswa::factory()->create([
            'user_id' => $studentUser->id,
            'guru_id' => $teacher->id,
            'nama' => 'Siswa Alur Uji',
            'nis' => 'NIS-ALUR-762001',
            'jurusan' => 'PPLG',
            'sekolah_id' => $schoolA->id,
        ]);
        $foreignStudent = Siswa::factory()->create([
            'sekolah_id' => $schoolB->id,
            'nama' => 'Siswa Sekolah Lain',
            'nis' => 'NIS-ALUR-762002',
        ]);
        $period = PeriodePkl::factory()->create([
            'sekolah_id' => $schoolA->id,
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subWeek()->toDateString(),
            'tanggal_selesai' => today()->addMonths(3)->toDateString(),
        ]);
        $foreignPeriod = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);
        $dudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Alur Uji', 'jurusan' => 'PPLG']);
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolA->id])->save();
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolA->id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $schoolA->id,
        ]);
        DudiKuota::factory()->create([
            'sekolah_id' => $schoolA->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'kuota' => 5,
        ]);
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($dudiUser);

        $this->actingAs($admin)
            ->get(route('admin.manajemen-siswa'))
            ->assertOk()
            ->assertSee('Siswa Alur Uji')
            ->assertSee('Mitra Alur Uji');

        $this->postJson(route('admin.penempatan.store', $period), [
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'guru_id' => $teacher->id,
        ])->assertCreated()->assertJsonPath('status', 'menunggu_dudi');

        $placementId = (int) $this->app['db']->table('penempatans')
            ->where('siswa_id', $student->id)
            ->value('id');

        $this->actingAs($dudiUser)
            ->from(route('dudi.penempatan'))
            ->post(route('dudi.penempatan.accept', $placementId), [
                'hari_kerja' => [1, 2, 3, 4, 5],
                'jam_masuk' => '08:00',
                'jam_pulang' => '17:00',
            ])
            ->assertRedirect(route('dudi.penempatan'));
        $this->assertDatabaseHas('penempatans', [
            'id' => $placementId,
            'status' => 'menunggu_persetujuan',
        ]);

        $this->actingAs($principal)
            ->post(route('kepsek.penempatan.setujui'), [
                'action' => 'single',
                'penempatan_id' => $placementId,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('penempatans', [
            'id' => $placementId,
            'status' => 'disetujui',
        ]);

        $this->actingAs($studentUser)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Mitra Alur Uji');

        $this->actingAs($teacherUser)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Mitra Alur Uji');

        $this->actingAs($principal)
            ->get(route('kepsek.dashboard'))
            ->assertOk()
            ->assertSee('Mitra Alur Uji');

        $this->actingAs($admin)
            ->postJson(route('admin.penempatan.store', $period), [
                'siswa_id' => $foreignStudent->id,
                'dudi_id' => $dudi->id,
            ])
            ->assertUnprocessable();

        $this->postJson(route('admin.penempatan.store', $foreignPeriod), [
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
        ])->assertNotFound();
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

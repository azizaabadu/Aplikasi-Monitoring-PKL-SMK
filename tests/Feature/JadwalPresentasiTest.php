<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalPresentasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_schedule_a_period_presentation_for_all_students(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $periode = PeriodePkl::factory()->create(['status' => 'berjalan']);
        $dudi = Dudi::factory()->create();
        $students = collect();

        foreach (range(1, 2) as $index) {
            $studentUser = User::factory()->create(['peran' => 'siswa']);
            $siswa = Siswa::factory()->create([
                'user_id' => $studentUser->id,
                'nis' => '202700000'.$index,
                'nama' => 'Siswa '.$index,
            ]);
            Penempatan::factory()->create([
                'siswa_id' => $siswa->id,
                'periode_pkl_id' => $periode->id,
                'dudi_id' => $dudi->id,
                'status' => 'disetujui',
            ]);
            $students->push($studentUser);
        }

        $this->actingAs($admin)
            ->get(route('admin.jadwal-presentasi'))
            ->assertOk()
            ->assertSee('Periode '.$periode->tahun_ajaran)
            ->assertSee('Lihat progres Bab I');

        $this->actingAs($admin)
            ->post(route('admin.jadwal-presentasi.update'), [
                'periode_pkl_id' => $periode->id,
                'presentasi_at' => '2027-01-15T09:30',
                'presentasi_lokasi' => 'Aula Sekolah',
                'catatan_presentasi' => 'Bawa berkas cetak.',
            ])
            ->assertRedirect(route('admin.jadwal-presentasi', ['periode_id' => $periode->id]))
            ->assertSessionHas('status', 'Jadwal presentasi berhasil disimpan.');

        $this->assertDatabaseHas('periode_pkl', [
            'id' => $periode->id,
            'presentasi_at' => '2027-01-15 09:30:00',
            'presentasi_lokasi' => 'Aula Sekolah',
            'catatan_presentasi' => 'Bawa berkas cetak.',
        ]);

        foreach ($students as $student) {
            $this->actingAs($student)
                ->get(route('siswa.laporan'))
                ->assertOk()
                ->assertSee('15/01/2027 09:30')
                ->assertSee('Aula Sekolah')
                ->assertSee('Bawa berkas cetak.');
        }
    }

    public function test_student_can_record_the_first_chapter_start_once_and_admin_can_view_it(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 23)->setTime(9, 0));
        $admin = User::factory()->create(['peran' => 'admin']);
        $student = User::factory()->create(['peran' => 'siswa']);
        $siswa = Siswa::factory()->create(['user_id' => $student->id, 'nama' => 'Siswa Bab Satu']);
        $periode = PeriodePkl::factory()->create();
        $dudi = Dudi::factory()->create();
        $penempatan = Penempatan::factory()->create([
            'siswa_id' => $siswa->id,
            'periode_pkl_id' => $periode->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($student)
            ->post(route('siswa.laporan.bab1.start'))
            ->assertRedirect(route('siswa.laporan'));

        $startedAt = $penempatan->fresh()->bab1_started_at;
        $this->assertSame(now()->toDateTimeString(), $startedAt->toDateTimeString());

        $this->travelTo(now()->addHour());
        $this->actingAs($student)
            ->post(route('siswa.laporan.bab1.start'))
            ->assertRedirect(route('siswa.laporan'));

        $this->assertSame(
            $startedAt->toDateTimeString(),
            $penempatan->fresh()->bab1_started_at->toDateTimeString(),
        );

        $this->actingAs($student)
            ->get(route('siswa.laporan'))
            ->assertOk()
            ->assertSee('Mulai dicatat pada')
            ->assertSee($startedAt->format('d/m/Y H:i'))
            ->assertDontSee('Mulai menyusun Bab I');

        $this->actingAs($admin)
            ->get(route('admin.jadwal-presentasi', ['periode_id' => $periode->id]))
            ->assertOk()
            ->assertSee('Siswa Bab Satu')
            ->assertSee('Sudah dimulai')
            ->assertSee($startedAt->format('d/m/Y H:i'));
    }

    public function test_admin_cannot_schedule_a_period_from_another_school(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $schoolA = $this->school('Sekolah Jadwal A', '821001');
        $schoolB = $this->school('Sekolah Jadwal B', '821002');
        $admin = User::factory()->create([
            'peran' => 'admin',
            'sekolah_id' => $schoolA->id,
        ]);
        $foreignPeriod = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal-presentasi.update'), [
                'periode_pkl_id' => $foreignPeriod->id,
                'presentasi_at' => '2027-01-15T09:30',
                'presentasi_lokasi' => 'Aula Sekolah',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('periode_pkl', [
            'id' => $foreignPeriod->id,
            'presentasi_lokasi' => 'Aula Sekolah',
        ]);
    }

    public function test_admin_must_provide_a_location_when_setting_a_presentation_time(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $periode = PeriodePkl::factory()->create();

        $this->actingAs($admin)
            ->from(route('admin.jadwal-presentasi'))
            ->post(route('admin.jadwal-presentasi.update'), [
                'periode_pkl_id' => $periode->id,
                'presentasi_at' => '2027-01-15T09:30',
            ])
            ->assertRedirect(route('admin.jadwal-presentasi'))
            ->assertSessionHasErrors('presentasi_lokasi');

        $this->assertDatabaseHas('periode_pkl', [
            'id' => $periode->id,
            'presentasi_at' => null,
        ]);
    }

    public function test_admin_can_clear_a_presentation_schedule(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $periode = PeriodePkl::factory()->create([
            'presentasi_at' => '2027-01-15 09:30:00',
            'presentasi_lokasi' => 'Aula Sekolah',
            'catatan_presentasi' => 'Bawa berkas cetak.',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal-presentasi.update'), [
                'periode_pkl_id' => $periode->id,
                'presentasi_at' => '',
                'presentasi_lokasi' => '',
                'catatan_presentasi' => '',
            ])
            ->assertRedirect(route('admin.jadwal-presentasi', ['periode_id' => $periode->id]))
            ->assertSessionHas('status', 'Jadwal presentasi berhasil dihapus.');

        $this->assertDatabaseHas('periode_pkl', [
            'id' => $periode->id,
            'presentasi_at' => null,
            'presentasi_lokasi' => null,
            'catatan_presentasi' => null,
        ]);
    }

    public function test_student_without_an_approved_placement_cannot_start_chapter_one(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);
        Siswa::factory()->create(['user_id' => $student->id]);

        $this->actingAs($student)
            ->post(route('siswa.laporan.bab1.start'))
            ->assertNotFound();
    }

    public function test_non_admin_cannot_manage_presentation_schedules(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);

        $this->actingAs($student)
            ->post(route('admin.jadwal-presentasi.update'), [])
            ->assertForbidden();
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

<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AbsensiPeringatan;
use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceAlertWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduler_notifies_student_parent_and_teacher_once_after_missed_checkin_tolerance(): void
    {
        $this->travelTo('2026-12-07 08:15:00');
        $scenario = $this->createScenario();

        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        foreach ([$scenario['student'], $scenario['parent'], $scenario['teacher']] as $recipient) {
            $this->assertDatabaseHas('absensi_peringatans', [
                'user_id' => $recipient->id,
                'siswa_id' => $scenario['siswa']->id,
                'jenis' => 'belum_absen_masuk',
                'tingkat' => 'warning',
            ]);
        }
        $this->assertDatabaseCount('absensi_peringatans', 3);

        $this->travelTo('2026-12-07 08:16:00');
        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        $this->assertDatabaseCount('absensi_peringatans', 3);
    }

    public function test_scheduler_notifies_student_parent_and_teacher_when_checkin_is_after_scheduled_start(): void
    {
        $this->travelTo('2026-12-07 10:42:00');
        $scenario = $this->createScenario();
        Absensi::query()->create([
            'siswa_id' => $scenario['siswa']->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '10:42:00',
            'status' => 'Hadir',
        ]);

        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        foreach ([$scenario['student'], $scenario['parent'], $scenario['teacher']] as $recipient) {
            $this->assertDatabaseHas('absensi_peringatans', [
                'user_id' => $recipient->id,
                'siswa_id' => $scenario['siswa']->id,
                'jenis' => 'terlambat',
                'tingkat' => 'warning',
            ]);
        }
        $this->assertDatabaseCount('absensi_peringatans', 3);

        $this->actingAs($scenario['parent'])
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee("Anak Anda, {$scenario['siswa']->nama}, terlambat masuk. Jadwal pukul 08:00, absen tercatat pukul 10:42.");

        $this->actingAs($scenario['teacher'])
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee("Siswa bimbingan {$scenario['siswa']->nama} terlambat masuk. Jadwal pukul 08:00, absen tercatat pukul 10:42.");

        $this->actingAs($scenario['teacher'])
            ->get(route('guru.presensi'))
            ->assertOk()
            ->assertSee('Ketepatan jam')
            ->assertSee('Terlambat');
    }

    public function test_scheduler_does_not_flag_checkin_at_scheduled_start_as_late(): void
    {
        $this->travelTo('2026-12-07 08:00:00');
        $scenario = $this->createScenario();
        Absensi::query()->create([
            'siswa_id' => $scenario['siswa']->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:00:00',
            'status' => 'Hadir',
        ]);

        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        $this->assertDatabaseMissing('absensi_peringatans', [
            'siswa_id' => $scenario['siswa']->id,
            'jenis' => 'terlambat',
        ]);
    }

    public function test_scheduler_does_not_send_missed_checkin_alert_on_non_working_day(): void
    {
        $this->travelTo('2026-12-08 08:16:00');
        $this->createScenario();

        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        $this->assertDatabaseCount('absensi_peringatans', 0);
    }

    public function test_scheduler_does_not_send_attendance_alert_for_sick_student(): void
    {
        $this->travelTo('2026-12-07 08:16:00');
        $scenario = $this->createScenario();
        Absensi::query()->create([
            'siswa_id' => $scenario['siswa']->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Sakit',
            'jam_masuk' => null,
        ]);

        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        $this->assertDatabaseCount('absensi_peringatans', 0);
    }

    public function test_scheduler_notifies_all_recipients_when_student_misses_checkout_tolerance(): void
    {
        $this->travelTo('2026-12-07 17:30:00');
        $scenario = $this->createScenario();
        Absensi::query()->create([
            'siswa_id' => $scenario['siswa']->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:00:00',
            'status' => 'Hadir',
        ]);

        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        $this->assertDatabaseCount('absensi_peringatans', 3);
        $this->assertDatabaseHas('absensi_peringatans', [
            'user_id' => $scenario['parent']->id,
            'jenis' => 'belum_absen_pulang',
        ]);
    }

    public function test_scheduler_raises_urgent_alert_when_there_is_no_attendance_after_shift_end(): void
    {
        $this->travelTo('2026-12-07 20:00:00');
        $scenario = $this->createScenario();

        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        $this->assertDatabaseCount('absensi_peringatans', 3);
        $this->assertDatabaseHas('absensi_peringatans', [
            'user_id' => $scenario['student']->id,
            'jenis' => 'tanpa_keterangan',
            'tingkat' => 'urgent',
        ]);
    }

    public function test_role_dashboards_show_personalized_attendance_alerts_and_bell_count(): void
    {
        $this->travelTo('2026-12-07 08:15:00');
        $scenario = $this->createScenario();

        $this->actingAs($scenario['student'])
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Anda belum melakukan absen masuk')
            ->assertSee('Buka notifikasi, 2 pemberitahuan belum dibaca');

        $this->actingAs($scenario['parent'])
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee("Anak Anda, {$scenario['siswa']->nama}, belum melakukan absen masuk");

        $this->actingAs($scenario['teacher'])
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee("Siswa bimbingan {$scenario['siswa']->nama} belum melakukan absen masuk");
    }

    public function test_dudi_can_complete_an_approved_placement_schedule_and_parent_and_teacher_receive_alerts_in_jakarta_time(): void
    {
        $this->travelTo('2026-12-07 01:15:00 UTC');
        $scenario = $this->createScenario();
        $scenario['placement']->update([
            'hari_kerja' => null,
            'jam_masuk' => null,
            'jam_pulang' => null,
        ]);
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $scenario['placement']->dudi->users()->attach($dudiUser);

        $this->actingAs($dudiUser)
            ->get(route('dudi.penempatan.process', $scenario['placement']))
            ->assertOk()
            ->assertSee('Lengkapi Jadwal Kerja Siswa');

        $this->actingAs($dudiUser)
            ->post(route('dudi.penempatan.accept', $scenario['placement']), [
                'hari_kerja' => [1],
                'jam_masuk' => '08:00',
                'jam_pulang' => '17:00',
            ])
            ->assertRedirect(route('dudi.penempatan'));

        $scenario['placement']->refresh();
        $this->assertSame('disetujui', $scenario['placement']->status);
        $this->assertSame([1], $scenario['placement']->hari_kerja);

        $this->actingAs($scenario['parent'])
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee("Anak Anda, {$scenario['siswa']->nama}, belum melakukan absen masuk");

        $this->actingAs($scenario['teacher'])
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee("Siswa bimbingan {$scenario['siswa']->nama} belum melakukan absen masuk");
    }

    public function test_notification_page_displays_attendance_alert_and_marks_it_read(): void
    {
        $this->travelTo('2026-12-07 08:15:00');
        $scenario = $this->createScenario();
        $this->artisan('app:check-attendance-alerts')->assertExitCode(0);

        $this->actingAs($scenario['parent'])
            ->get(route('notifications'))
            ->assertOk()
            ->assertSee("Anak Anda, {$scenario['siswa']->nama}, belum melakukan absen masuk");

        $warning = AbsensiPeringatan::query()
            ->where('user_id', $scenario['parent']->id)
            ->firstOrFail();
        $this->assertNotNull($warning->read_at);
    }

    /**
     * @return array{student: User, parent: User, teacher: User, siswa: Siswa, placement: Penempatan}
     */
    private function createScenario(): array
    {
        $dudi = Dudi::factory()->create();
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(7)->toDateString(),
            'tanggal_selesai' => today()->addDays(7)->toDateString(),
        ]);

        $teacher = User::factory()->create(['peran' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $teacher->id,
            'nama' => 'Guru Pembimbing',
        ]);
        $student = User::factory()->create(['peran' => 'siswa']);
        $siswa = Siswa::factory()->create([
            'user_id' => $student->id,
            'guru_id' => $guru->id,
            'dudi_id' => $dudi->id,
            'nama' => 'Siswa Uji',
        ]);
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        OrangTua::query()->create([
            'user_id' => $parent->id,
            'siswa_id' => $siswa->id,
            'nama_ayah' => 'Orang Tua Uji',
        ]);
        $placement = Penempatan::factory()->create([
            'siswa_id' => $siswa->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
            'hari_kerja' => [1],
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
        ]);
        DudiSekolah::query()->create([
            'sekolah_id' => $placement->sekolah_id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $placement->sekolah_id,
        ]);

        return compact('student', 'parent', 'teacher', 'siswa', 'placement');
    }
}

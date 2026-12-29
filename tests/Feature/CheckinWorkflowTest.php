<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckinWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkin_page_is_available_when_the_student_profile_is_missing(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);

        $response = $this->actingAs($student)->get(route('siswa.checkin'));

        $response->assertOk()->assertSee('Profil siswa belum terhubung');
    }

    public function test_student_without_a_profile_cannot_submit_checkin(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);

        $response = $this->actingAs($student)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), [
                'status' => 'Izin',
                'kondisi' => 'baik',
            ]);

        $response->assertRedirect(route('siswa.checkin'))
            ->assertSessionHas('error', 'Profil siswa tidak ditemukan atau belum terhubung dengan akun Anda.');
        $this->assertDatabaseCount('absensis', 0);
    }

 fitur-ui-siswa
    public function test_student_can_submit_permit_status_with_selfie_and_without_location(): void
    {
        Storage::fake('local');
        $studentUser = User::factory()->create(['peran' => 'siswa']);
        $student = Siswa::factory()->create([
            'user_id' => $studentUser->id,
        ]);

        $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), [
                'status' => 'Izin',
                'kondisi' => 'kurang_sehat',
                'catatan' => 'Mengurus keperluan keluarga.',
                'foto_selifie' => UploadedFile::fake()->createWithContent(
                    'selfie.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7+ZJ8AAAAASUVORK5CYII='),
                ),
            ])
            ->assertRedirect(route('siswa.checkin'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $student->id,
            'status' => 'Izin',
            'kondisi' => 'kurang_sehat',
        ]);
    }

    public function test_student_can_submit_checkin_for_an_active_placement(): void

    public function test_student_can_report_a_field_issue_while_unwell_for_an_active_placement(): void
 main
    {
        Storage::fake('local');
        $studentUser = User::factory()->create(['peran' => 'siswa']);
        $dudi = Dudi::factory()->create();
        $student = Siswa::factory()->create([
            'user_id' => $studentUser->id,
            'dudi_id' => $dudi->id,
        ]);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->toDateString(),
            'tanggal_selesai' => today()->addWeeks(4)->toDateString(),
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
        ]);
        DB::table('dudi_locations')->insert([
            'dudi_id' => $dudi->id,
            'latitude' => 1.1298,
            'longitude' => 104.0531,
            'accuracy_meters' => 3,
            'captured_by' => $studentUser->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Storage::fake('local');

        $response = $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), [
                'status' => 'Hadir',
                'kondisi' => 'kurang_sehat',
                'ada_kendala' => '1',
                'catatan' => 'Memulai kegiatan praktik.',
                'foto_selifie' => UploadedFile::fake()->image('presensi.jpg'),
                'latitude' => 1.1298,
                'longitude' => 104.0531,
                'accuracy_meters' => 3,
                'location_checked_at' => now()->timestamp,
            ]);

        $response->assertRedirect(route('siswa.checkin'))
            ->assertSessionHas('status', 'Check-in kehadiran dan kondisi hari ini berhasil dicatat.');
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $student->id,
            'status' => 'Hadir',
            'kondisi' => 'kurang_sehat',
            'ada_kendala' => true,
            'catatan' => 'Memulai kegiatan praktik.',
            'lokasi' => $dudi->nama_dudi.' (1.129800, 104.053100; akurasi ±3 m)',
        ]);
        $attendance = Absensi::query()->where('siswa_id', $student->id)->firstOrFail();
        Storage::disk('local')->assertExists($attendance->foto_selifie);

        $this->actingAs($studentUser)
            ->get(route('siswa.checkin.foto', $attendance))
            ->assertOk();

        $otherStudentUser = User::factory()->create(['peran' => 'siswa']);
        Siswa::factory()->create(['user_id' => $otherStudentUser->id]);
        $this->actingAs($otherStudentUser)
            ->get(route('siswa.checkin.foto', $attendance))
            ->assertForbidden();

        $this->actingAs($studentUser)
            ->get(route('siswa.checkin'))
            ->assertOk()
            ->assertSeeText('Kurang Sehat')
            ->assertSeeText('Ada kendala lapangan');
        $this->assertSame(
            1,
            Absensi::query()
                ->where('siswa_id', $student->id)
                ->whereDate('tanggal', today())
                ->count()
        );

        $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), [
                'status' => 'Hadir',
                'kondisi' => 'baik',
                'foto_selifie' => UploadedFile::fake()->createWithContent(
                    'selfie.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7+ZJ8AAAAASUVORK5CYII='),
                ),
                'latitude' => 1.1298,
                'longitude' => 104.0531,
                'accuracy_meters' => 3,
                'location_checked_at' => now()->timestamp,
            ])
            ->assertRedirect(route('siswa.checkin'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $student->id,
            'catatan' => null,
        ]);

        $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), [
                'status' => 'Hadir',
                'kondisi' => 'baik',
                'foto_selifie' => UploadedFile::fake()->createWithContent(
                    'selfie.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7+ZJ8AAAAASUVORK5CYII='),
                ),
                'latitude' => 1.1320,
                'longitude' => 104.0531,
                'accuracy_meters' => 3,
                'location_checked_at' => now()->timestamp,
            ])
            ->assertRedirect(route('siswa.checkin'))
            ->assertSessionHasErrors(['latitude']);
    }

    public function test_student_attendance_history_shows_whether_the_checkin_was_late(): void
    {
        $this->travelTo('2026-12-07 10:42:00');
        $studentUser = User::factory()->create(['peran' => 'siswa']);
        $student = Siswa::factory()->create(['user_id' => $studentUser->id]);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(7)->toDateString(),
            'tanggal_selesai' => today()->addDays(7)->toDateString(),
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5],
            'jam_masuk' => '08:00:00',
        ]);
        Absensi::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '10:42:00',
            'status' => 'Hadir',
        ]);

        $this->actingAs($studentUser)
            ->get(route('siswa.checkin'))
            ->assertOk()
            ->assertSee('Ketepatan Jam')
            ->assertSee('Terlambat');
    }

    public function test_student_can_check_out_without_overwriting_the_original_checkin_time(): void
    {
        $this->travelTo('2026-12-07 08:00:00');
        $studentUser = User::factory()->create(['peran' => 'siswa']);
        $dudi = Dudi::factory()->create();
        $student = Siswa::factory()->create([
            'user_id' => $studentUser->id,
            'dudi_id' => $dudi->id,
        ]);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->toDateString(),
            'tanggal_selesai' => today()->addWeeks(4)->toDateString(),
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
        ]);
        DB::table('dudi_locations')->insert([
            'dudi_id' => $dudi->id,
            'latitude' => 1.3,
            'longitude' => 103.8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Storage::fake('local');
        $checkinPayload = [
            'status' => 'Hadir',
            'kondisi' => 'baik',
            'foto_selifie' => UploadedFile::fake()->image('presensi-pagi.jpg'),
            'latitude' => 1.3,
            'longitude' => 103.8,
            'accuracy_meters' => 4,
            'location_checked_at' => now()->timestamp,
        ];

        $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), $checkinPayload)
            ->assertRedirect(route('siswa.checkin'));

        $this->travelTo('2026-12-07 08:03:00');
        $checkinPayload['foto_selifie'] = UploadedFile::fake()->image('presensi-perbarui.jpg');
        $checkinPayload['location_checked_at'] = now()->timestamp;
        $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), $checkinPayload)
            ->assertRedirect(route('siswa.checkin'));

        $this->travelTo('2026-12-07 17:30:00');
        $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.checkout'))
            ->assertRedirect(route('siswa.checkin'));

        $attendance = Absensi::query()->where('siswa_id', $student->id)->firstOrFail();
        $this->assertSame('08:00', substr($attendance->jam_masuk, 0, 5));
        $this->assertSame('17:30', substr($attendance->jam_pulang, 0, 5));
        $this->assertDatabaseCount('absensis', 1);

        $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.checkout'))
            ->assertStatus(409);

        $this->assertDatabaseCount('absensis', 1);
    }
}

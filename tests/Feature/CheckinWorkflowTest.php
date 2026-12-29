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
                'status' => 'Hadir',
                'kondisi' => 'baik',
            ]);

        $response->assertRedirect(route('siswa.checkin'))
            ->assertSessionHas('error', 'Profil siswa tidak ditemukan atau belum terhubung dengan akun Anda.');
        $this->assertDatabaseCount('absensis', 0);
    }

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

        $response = $this->actingAs($studentUser)
            ->from(route('siswa.checkin'))
            ->post(route('siswa.checkin.store'), [
                'status' => 'Hadir',
                'kondisi' => 'baik',
                'catatan' => 'Memulai kegiatan praktik.',
                'foto_selifie' => UploadedFile::fake()->createWithContent(
                    'selfie.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7+ZJ8AAAAASUVORK5CYII='),
                ),
                'latitude' => 1.1298,
                'longitude' => 104.0531,
                'accuracy_meters' => 3,
                'location_checked_at' => now()->timestamp,
            ]);

        $response->assertRedirect(route('siswa.checkin'));
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $student->id,
            'status' => 'Hadir',
            'kondisi' => 'baik',
            'catatan' => 'Memulai kegiatan praktik.',
        ]);
        $this->assertStringStartsWith($dudi->nama_dudi, (string) Absensi::query()->where('siswa_id', $student->id)->value('lokasi'));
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
}

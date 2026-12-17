<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiswaLogbookWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_logbook_forms_render_geofence_fields_for_the_location_script(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);

        $response = $this->actingAs($student)->get(route('siswa.logbook'));

        $response->assertOk();
        foreach (['latitude', 'longitude', 'accuracy_meters', 'location_checked_at'] as $field) {
            $this->assertSame(2, substr_count($response->getContent(), 'name="'.$field.'"'));
        }
    }

    public function test_student_cannot_edit_a_logbook_waiting_for_approval(): void
    {
        $user = User::factory()->create(['peran' => 'siswa']);
        $siswa = Siswa::factory()->create(['user_id' => $user->id]);
        $dudi = Dudi::factory()->create();
        $periode = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subMonth()->toDateString(),
            'tanggal_selesai' => today()->addMonth()->toDateString(),
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $siswa->id,
            'periode_pkl_id' => $periode->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);
        DB::table('dudi_locations')->insert([
            'dudi_id' => $dudi->id,
            'latitude' => 1.3000000,
            'longitude' => 103.8000000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $jurnal = Jurnal::query()->create([
            'siswa_id' => $siswa->id,
            'tanggal' => today()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'kegiatan' => 'Kegiatan yang sudah dikirim ke pembimbing.',
            'status' => 'Pending',
            'is_draft' => false,
        ]);

        $this->actingAs($user)
            ->from(route('siswa.logbook'))
            ->put(route('siswa.logbook.update', $jurnal), [
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'kegiatan' => 'Perubahan saat menunggu persetujuan.',
                'action' => 'submit',
            ])
            ->assertRedirect(route('siswa.logbook'))
            ->assertSessionHas('error', 'Logbook hanya dapat diubah saat masih berupa draf atau perlu revisi.');

        $this->assertDatabaseHas('jurnals', [
            'id' => $jurnal->id,
            'status' => 'Pending',
            'kegiatan' => 'Kegiatan yang sudah dikirim ke pembimbing.',
        ]);
    }

    public function test_student_can_edit_and_resubmit_a_logbook_returned_for_revision(): void
    {
        $user = User::factory()->create(['peran' => 'siswa']);
        $siswa = Siswa::factory()->create(['user_id' => $user->id]);
        $dudi = Dudi::factory()->create();
        $periode = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subMonth()->toDateString(),
            'tanggal_selesai' => today()->addMonth()->toDateString(),
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $siswa->id,
            'periode_pkl_id' => $periode->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);
        DB::table('dudi_locations')->insert([
            'dudi_id' => $dudi->id,
            'latitude' => 1.3000000,
            'longitude' => 103.8000000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $jurnal = Jurnal::query()->create([
            'siswa_id' => $siswa->id,
            'tanggal' => today()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'kegiatan' => 'Kegiatan yang diminta untuk diperbaiki.',
            'status' => 'Ditolak',
            'is_draft' => false,
        ]);

        $this->actingAs($user)
            ->from(route('siswa.logbook'))
            ->put(route('siswa.logbook.update', $jurnal), [
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'kegiatan' => 'Kegiatan sudah diperbaiki dan dikirim ulang.',
                'action' => 'submit',
                'latitude' => 1.3000000,
                'longitude' => 103.8000000,
                'accuracy_meters' => 4,
                'location_checked_at' => now()->timestamp,
            ])
            ->assertRedirect(route('siswa.logbook'));

        $this->assertDatabaseHas('jurnals', [
            'id' => $jurnal->id,
            'status' => 'Pending',
            'kegiatan' => 'Kegiatan sudah diperbaiki dan dikirim ulang.',
        ]);
    }
}

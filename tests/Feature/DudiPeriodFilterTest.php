<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DudiPeriodFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_dudi_checkin_history_is_scoped_to_its_selected_period_and_filters(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $otherPeriod = PeriodePkl::factory()->create([
            'tanggal_mulai' => today()->subDays(30)->toDateString(),
            'tanggal_selesai' => today()->subDays(20)->toDateString(),
        ]);
        $selectedPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        $otherPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $otherPeriod->id,
            'status' => 'disetujui',
        ]);
        $selectedStudent = $selectedPlacement->siswa;
        $otherStudent = $otherPlacement->siswa;
        Absensi::query()->create([
            'siswa_id' => $selectedStudent->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:00:00',
            'status' => 'Hadir',
            'lokasi' => 'Lokasi periode aktif',
        ]);
        Absensi::query()->create([
            'siswa_id' => $otherStudent->id,
            'tanggal' => today()->subDays(25)->toDateString(),
            'jam_masuk' => '08:10:00',
            'status' => 'Hadir',
            'lokasi' => 'Lokasi periode lama',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.kehadiran', [
                'periode_pkl_id' => $period->id,
                'tanggal' => today()->toDateString(),
                'siswa_id' => $selectedStudent->id,
            ]))
            ->assertOk()
            ->assertSee('Lokasi periode aktif')
            ->assertDontSee('Lokasi periode lama');
    }

    public function test_dudi_cannot_select_another_partners_period(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $otherDudi = Dudi::factory()->create();
        $otherPlacement = Penempatan::factory()->create([
            'dudi_id' => $otherDudi->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.kehadiran', ['periode_pkl_id' => $otherPlacement->periode_pkl_id]))
            ->assertNotFound();
    }

    public function test_dudi_assessments_are_saved_separately_for_each_period(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $student = Siswa::factory()->create();
        $firstPeriod = PeriodePkl::factory()->create(['status' => 'berjalan']);
        $secondPeriod = PeriodePkl::factory()->create();

        foreach ([$firstPeriod, $secondPeriod] as $period) {
            Penempatan::factory()->create([
                'siswa_id' => $student->id,
                'dudi_id' => $dudi->id,
                'periode_pkl_id' => $period->id,
                'status' => 'disetujui',
            ]);
        }

        $this->actingAs($user)
            ->get(route('dudi.penilaian', ['periode_pkl_id' => $firstPeriod->id]))
            ->assertOk()
            ->assertSee($student->nama);

        foreach ([$firstPeriod, $secondPeriod] as $index => $period) {
            $this->actingAs($user)
                ->from(route('dudi.penilaian', ['periode_pkl_id' => $period->id]))
                ->put(route('dudi.penilaian.update', $student), [
                    'periode_pkl_id' => $period->id,
                    'nilai_teknis' => 80 + $index,
                    'nilai_non_teknis' => 90,
                ])
                ->assertRedirect();
        }

        $this->assertDatabaseCount('penilaians', 2);
        $this->assertDatabaseHas('penilaians', [
            'siswa_id' => $student->id,
            'penilai' => 'Industri',
            'periode_pkl_id' => $firstPeriod->id,
            'nilai_teknis' => 80,
        ]);
        $this->assertDatabaseHas('penilaians', [
            'siswa_id' => $student->id,
            'penilai' => 'Industri',
            'periode_pkl_id' => $secondPeriod->id,
            'nilai_teknis' => 81,
        ]);
    }

    private function createDudiUser(Dudi $dudi): User
    {
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($user);

        return $user;
    }
}

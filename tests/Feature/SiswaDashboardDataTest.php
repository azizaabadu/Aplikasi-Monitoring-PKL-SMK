<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaDashboardDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_today_attendance_in_the_active_period(): void
    {
        $user = User::factory()->create(['peran' => 'siswa']);
        $student = Siswa::factory()->create(['user_id' => $user->id]);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subWeek()->toDateString(),
            'tanggal_selesai' => today()->addWeek()->toDateString(),
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        Absensi::query()->create([
            'siswa_id' => $student->id,
            'sekolah_id' => $student->sekolah_id,
            'tanggal' => today(),
            'status' => 'Hadir',
            'kondisi' => 'baik',
        ]);

        $response = $this->actingAs($user)->get(route('siswa.dashboard'));

        $response->assertOk()
            ->assertViewHas('presentCount', 1)
            ->assertViewHas('totalCheckins', 1)
            ->assertViewHas('todayCheckin', fn ($record): bool => $record?->status === 'Hadir');
    }

    public function test_report_keeps_approved_placement_when_a_new_placement_is_pending(): void
    {
        $user = User::factory()->create(['peran' => 'siswa']);
        $student = Siswa::factory()->create(['user_id' => $user->id]);
        $period = PeriodePkl::factory()->create(['status' => 'berjalan']);
        $approved = Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        $nextPeriod = PeriodePkl::factory()->create(['tahun_ajaran' => '2099/2100']);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $nextPeriod->id,
            'status' => 'menunggu_dudi',
        ]);

        $response = $this->actingAs($user)->get(route('siswa.laporan'));

        $response->assertOk()
            ->assertViewHas('penempatan', fn (Penempatan $placement): bool => $placement->is($approved))
            ->assertSee('Alur Laporan Akhir & Rekapitulasi PKL');
    }
}

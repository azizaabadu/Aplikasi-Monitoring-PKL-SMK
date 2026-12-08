<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DudiNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dudi_notification_badge_counts_pending_items_for_its_mitra(): void
    {
        $this->freezeTime();

        $dudi = Dudi::factory()->create(['aktif' => true]);
        $this->createActivePartnership($dudi);
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($user);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);

        $pendingPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'menunggu_dudi',
        ]);
        $pendingPlacement->siswa()->update(['nama' => 'Siswa Menunggu Penempatan']);

        $approvedPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        $approvedPlacement->siswa()->update(['nama' => 'Siswa Menunggu Logbook']);
        Jurnal::query()->create([
            'siswa_id' => $approvedPlacement->siswa_id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Menyusun laporan pekerjaan.',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        Absensi::query()->create([
            'siswa_id' => $approvedPlacement->siswa_id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:00:00',
            'status' => 'Hadir',
            'lokasi' => 'Mitra DUDI',
        ]);
        $feedback = $dudi->feedback()->create([
            'penempatan_id' => $approvedPlacement->id,
            'siswa_id' => $approvedPlacement->siswa_id,
            'ditulis_oleh' => $user->id,
            'kategori' => 'Saran perbaikan',
            'judul' => 'Perlu tindak lanjut',
            'deskripsi' => 'Catatan menunggu tindak lanjut dari sekolah.',
            'status' => 'baru',
        ]);

        $otherDudi = Dudi::factory()->create(['aktif' => true]);
        $otherPlacement = Penempatan::factory()->create([
            'dudi_id' => $otherDudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $otherPlacement->siswa()->update(['nama' => 'Siswa Mitra Lain']);

        $response = $this->actingAs($user)
            ->get(route('notifications'));

        $response
            ->assertOk()
            ->assertSee('Buka notifikasi, 2 notifikasi masuk')
            ->assertSee('data-dudi-menu-count="penempatan"', false)
            ->assertSee('data-dudi-menu-count="logbook"', false)
            ->assertSee('data-dudi-menu-count="kehadiran"', false)
            ->assertSee('data-dudi-menu-count="feedback"', false)
            ->assertSee('data-dudi-menu-count="penilaian"', false)
            ->assertSee('Penempatan menunggu konfirmasi')
            ->assertSee('Logbook menunggu pengesahan')
            ->assertSee('Siswa Menunggu Penempatan')
            ->assertSee('Siswa Menunggu Logbook')
            ->assertDontSee('Siswa Mitra Lain');
        $this->assertMatchesRegularExpression(
            '/<span[^>]*bg-rose-600[^>]*aria-hidden="true">\s*2\s*<\/span>/',
            $response->getContent()
        );

        $feedback->update(['status' => 'sedang ditindaklanjuti']);

        $this->actingAs($user)
            ->get(route('notifications'))
            ->assertOk()
            ->assertDontSee('data-dudi-menu-count="feedback"', false);
    }

    public function test_opening_attendance_and_assessment_menus_marks_new_items_as_read(): void
    {
        $this->freezeTime();

        $dudi = Dudi::factory()->create(['aktif' => true]);
        $this->createActivePartnership($dudi);
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($user);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        Absensi::query()->create([
            'siswa_id' => $placement->siswa_id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:00:00',
            'status' => 'Hadir',
            'lokasi' => 'Mitra DUDI',
        ]);

        $this->actingAs($user)
            ->get(route('notifications'))
            ->assertOk()
            ->assertSee('data-dudi-menu-count="kehadiran"', false)
            ->assertSee('data-dudi-menu-count="penilaian"', false);

        $this->actingAs($user)
            ->get(route('dudi.kehadiran'))
            ->assertOk()
            ->assertDontSee('data-dudi-menu-count="kehadiran"', false)
            ->assertSee('data-dudi-menu-count="penilaian"', false);

        $this->actingAs($user)
            ->get(route('dudi.penilaian'))
            ->assertOk()
            ->assertDontSee('data-dudi-menu-count="penilaian"', false);
    }

    public function test_placement_and_logbook_badges_remain_until_their_status_is_resolved(): void
    {
        $this->freezeTime();

        $dudi = Dudi::factory()->create(['aktif' => true]);
        $this->createActivePartnership($dudi);
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($user);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $pendingPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'menunggu_dudi',
        ]);
        $approvedPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        $logbook = Jurnal::query()->create([
            'siswa_id' => $approvedPlacement->siswa_id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Menyusun laporan pekerjaan.',
            'status' => 'Pending',
            'is_draft' => false,
        ]);

        $this->actingAs($user)
            ->get(route('dudi.penempatan'))
            ->assertOk()
            ->assertSee('data-dudi-menu-count="penempatan"', false)
            ->assertSee('data-dudi-menu-count="logbook"', false);

        $this->actingAs($user)
            ->get(route('dudi.logbook'))
            ->assertOk()
            ->assertSee('data-dudi-menu-count="logbook"', false);

        $pendingPlacement->update(['status' => 'menunggu_persetujuan']);
        $logbook->update(['status' => 'Disetujui']);

        $this->actingAs($user)
            ->get(route('notifications'))
            ->assertOk()
            ->assertDontSee('data-dudi-menu-count="penempatan"', false)
            ->assertDontSee('data-dudi-menu-count="logbook"', false);
    }

    private function createActivePartnership(Dudi $dudi): void
    {
        $schoolId = app(TenantContext::class)->sekolahId();

        DudiSekolah::query()->create([
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $schoolId,
        ]);
    }
}

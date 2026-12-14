<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KepsekDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_period_scoped_prd_metrics_and_excludes_other_periods(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $activePeriod = PeriodePkl::factory()->create([
            'tahun_ajaran' => '2026/2027',
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $oldPeriod = PeriodePkl::factory()->create([
            'tahun_ajaran' => '2025/2026',
            'status' => 'selesai',
            'tanggal_mulai' => today()->subDays(50)->toDateString(),
            'tanggal_selesai' => today()->subDays(40)->toDateString(),
        ]);
        $activeDudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Periode Aktif']);
        $oldDudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Periode Lama']);
        DudiKuota::factory()->create([
            'dudi_id' => $activeDudi->id,
            'periode_pkl_id' => $activePeriod->id,
            'kuota' => 8,
        ]);
        DudiKuota::factory()->create([
            'dudi_id' => $oldDudi->id,
            'periode_pkl_id' => $oldPeriod->id,
            'kuota' => 60,
        ]);

        $approvedStudent = Siswa::factory()->create(['jurusan' => 'PPLG', 'nama' => 'Siswa Disahkan A']);
        $secondApprovedStudent = Siswa::factory()->create(['jurusan' => 'PPLG', 'nama' => 'Siswa Disahkan B']);
        $waitingDudiStudent = Siswa::factory()->create(['jurusan' => 'PPLG']);
        $waitingApprovalStudent = Siswa::factory()->create(['jurusan' => 'PPLG']);
        $rejectedStudent = Siswa::factory()->create(['jurusan' => 'PPLG']);
        Siswa::factory()->create(['jurusan' => 'PPLG']);
        $oldPeriodStudent = Siswa::factory()->create(['jurusan' => 'TKJ', 'nama' => 'Siswa Periode Lama']);

        $approvedPlacement = Penempatan::factory()->create([
            'siswa_id' => $approvedStudent->id,
            'periode_pkl_id' => $activePeriod->id,
            'dudi_id' => $activeDudi->id,
            'status' => 'disetujui',
        ]);
        DudiSekolah::query()->create([
            'sekolah_id' => $approvedPlacement->sekolah_id,
            'dudi_id' => $activeDudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $approvedPlacement->sekolah_id,
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $secondApprovedStudent->id,
            'periode_pkl_id' => $activePeriod->id,
            'dudi_id' => $activeDudi->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $waitingDudiStudent->id,
            'periode_pkl_id' => $activePeriod->id,
            'dudi_id' => $activeDudi->id,
            'status' => 'menunggu_dudi',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $waitingApprovalStudent->id,
            'periode_pkl_id' => $activePeriod->id,
            'dudi_id' => $activeDudi->id,
            'status' => 'menunggu_persetujuan',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $rejectedStudent->id,
            'periode_pkl_id' => $activePeriod->id,
            'dudi_id' => $activeDudi->id,
            'status' => 'ditolak',
        ]);
        $oldPlacement = Penempatan::factory()->create([
            'siswa_id' => $oldPeriodStudent->id,
            'periode_pkl_id' => $oldPeriod->id,
            'dudi_id' => $oldDudi->id,
            'status' => 'disetujui',
        ]);

        Absensi::query()->create([
            'siswa_id' => $approvedStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
            'kondisi' => 'baik',
            'ada_kendala' => true,
        ]);
        Absensi::query()->create([
            'siswa_id' => $secondApprovedStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Sakit',
            'kondisi' => 'kurang_sehat',
            'catatan' => 'Kendala aktif untuk diperhatikan',
        ]);
        Absensi::query()->create([
            'siswa_id' => $oldPeriodStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
            'kondisi' => 'ada_kendala',
            'catatan' => 'Kendala dari periode lama',
        ]);
        Absensi::query()->create([
            'siswa_id' => $rejectedStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Sakit',
            'kondisi' => 'kurang_sehat',
            'catatan' => 'Kendala dari penempatan ditolak',
        ]);

        Jurnal::query()->create([
            'siswa_id' => $approvedStudent->id,
            'tanggal' => today()->subDay()->toDateString(),
            'kegiatan' => 'Logbook tepat waktu periode aktif',
            'status' => 'Disetujui',
            'terlambat' => false,
            'is_draft' => false,
        ]);
        Jurnal::query()->create([
            'siswa_id' => $secondApprovedStudent->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Logbook terlambat periode aktif',
            'status' => 'Pending',
            'terlambat' => true,
            'is_draft' => false,
        ]);
        Jurnal::query()->create([
            'siswa_id' => $rejectedStudent->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Logbook dari penempatan ditolak',
            'status' => 'Pending',
            'terlambat' => true,
            'is_draft' => false,
        ]);
        Jurnal::query()->create([
            'siswa_id' => $approvedStudent->id,
            'tanggal' => today()->subDays(30)->toDateString(),
            'kegiatan' => 'Logbook di luar rentang periode aktif',
            'status' => 'Disetujui',
            'terlambat' => false,
            'is_draft' => false,
        ]);
        Jurnal::query()->create([
            'siswa_id' => $oldPeriodStudent->id,
            'tanggal' => today()->subDays(45)->toDateString(),
            'kegiatan' => 'Logbook periode lama',
            'status' => 'Disetujui',
            'terlambat' => false,
            'is_draft' => false,
        ]);

        DudiFeedback::factory()->create([
            'dudi_id' => $activeDudi->id,
            'siswa_id' => $approvedStudent->id,
            'penempatan_id' => $approvedPlacement->id,
            'kategori' => 'Pelanggaran',
            'tingkat' => 'berat',
            'judul' => 'Pelanggaran periode aktif',
        ]);
        DudiFeedback::factory()->create([
            'dudi_id' => $oldDudi->id,
            'siswa_id' => $oldPeriodStudent->id,
            'penempatan_id' => $oldPlacement->id,
            'kategori' => 'Pelanggaran',
            'tingkat' => 'ringan',
            'judul' => 'Pelanggaran periode lama',
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.dashboard'))
            ->assertOk()
            ->assertSeeText('2026/2027')
            ->assertSeeText('Kuota terisi: 4 / 8')
            ->assertSeeText('Belum ditempatkan: 3')
            ->assertSeeText('Menunggu DUDI: 1')
            ->assertSeeText('Menunggu pengesahan: 1')
            ->assertSeeText('Disahkan: 2')
            ->assertSeeText('Ditolak: 1')
            ->assertSee('text-2xl font-black text-rose-700">1</span>', false)
            ->assertSeeText('50%')
            ->assertSeeText('Tepat waktu')
            ->assertSeeText('Terlambat')
            ->assertSeeText('Berat')
            ->assertSeeText('1')
            ->assertSeeText('Ringan')
            ->assertSeeText('0')
            ->assertSeeText('Kendala aktif untuk diperhatikan')
            ->assertSeeText('Ada kendala lapangan')
            ->assertDontSeeText('Kendala dari periode lama')
            ->assertDontSeeText('Kendala dari penempatan ditolak')
            ->assertDontSeeText('Logbook dari penempatan ditolak')
            ->assertDontSeeText('Logbook di luar rentang periode aktif')
            ->assertDontSeeText('Siswa Periode Lama')
            ->assertDontSeeText('Pelanggaran periode lama');
    }

    public function test_dashboard_uses_the_latest_period_when_no_period_is_running_or_accepting_applications(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $olderPeriod = PeriodePkl::factory()->create([
            'tahun_ajaran' => 'Periode Sebelumnya',
            'status' => 'selesai',
            'tanggal_mulai' => today()->subDays(50)->toDateString(),
            'tanggal_selesai' => today()->subDays(40)->toDateString(),
        ]);
        $latestPeriod = PeriodePkl::factory()->create([
            'tahun_ajaran' => 'Periode Terbaru',
            'status' => 'selesai',
            'tanggal_mulai' => today()->subDays(20)->toDateString(),
            'tanggal_selesai' => today()->subDays(10)->toDateString(),
        ]);
        $olderStudent = Siswa::factory()->create(['nama' => 'Siswa di Periode Sebelumnya']);
        $latestStudent = Siswa::factory()->create(['nama' => 'Siswa di Periode Terbaru']);
        Penempatan::factory()->create([
            'siswa_id' => $olderStudent->id,
            'periode_pkl_id' => $olderPeriod->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $latestStudent->id,
            'periode_pkl_id' => $latestPeriod->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.dashboard'))
            ->assertOk()
            ->assertSeeText('Periode Terbaru')
            ->assertSeeText('Siswa di Periode Terbaru')
            ->assertDontSeeText('Siswa di Periode Sebelumnya');
    }

    public function test_dashboard_handles_an_empty_period_list_without_period_statistics(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        Siswa::factory()->create(['jurusan' => 'PPLG']);

        $this->actingAs($head)
            ->get(route('kepsek.dashboard'))
            ->assertOk()
            ->assertSeeText('Belum ada periode PKL')
            ->assertSeeText('Kuota terisi: 0 / 0')
            ->assertSeeText('Belum ada logbook terkirim pada periode ini.');
    }

    public function test_head_can_open_every_dashboard_page_without_an_active_period(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $student = Siswa::factory()->create();
        $this->actingAs($head);

        foreach ([
            route('kepsek.dashboard'),
            route('kepsek.penempatan'),
            route('kepsek.monitoring'),
            route('kepsek.feedback'),
            route('kepsek.penilaian'),
            route('kepsek.mitra'),
            route('kepsek.pengaturan'),
            route('kepsek.siswa', $student),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}

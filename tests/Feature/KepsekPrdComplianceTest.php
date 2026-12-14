<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KepsekPrdComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_head_approves_only_current_period_placements_and_records_the_approver(): void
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
        $activePlacement = Penempatan::factory()->create([
            'periode_pkl_id' => $activePeriod->id,
            'status' => 'menunggu_persetujuan',
        ]);
        $guruUser = User::factory()->create(['peran' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $guruUser->id,
            'nama' => 'Guru Pembimbing',
        ]);
        $activePlacement->siswa->update(['guru_id' => $guru->id]);
        $oldPlacement = Penempatan::factory()->create([
            'periode_pkl_id' => $oldPeriod->id,
            'status' => 'menunggu_persetujuan',
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.penempatan'))
            ->assertOk()
            ->assertSeeText($activePlacement->siswa->nama)
            ->assertDontSeeText($oldPlacement->siswa->nama);

        $this->post(route('kepsek.penempatan.setujui'), ['action' => 'all'])
            ->assertRedirect();

        $this->assertDatabaseHas('penempatans', [
            'id' => $activePlacement->id,
            'status' => 'disetujui',
        ]);
        $this->assertDatabaseHas('penempatans', [
            'id' => $oldPlacement->id,
            'status' => 'menunggu_persetujuan',
        ]);
        $this->assertDatabaseHas('penempatan_histories', [
            'penempatan_id' => $activePlacement->id,
            'user_id' => $head->id,
            'aksi' => 'disetujui',
            'status_sebelum' => 'menunggu_persetujuan',
            'status_sesudah' => 'disetujui',
        ]);
    }

    public function test_monitoring_includes_sick_students_and_excludes_other_periods_and_unapproved_placements(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $activePeriod = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $oldPeriod = PeriodePkl::factory()->create([
            'status' => 'selesai',
            'tanggal_mulai' => today()->subDays(50)->toDateString(),
            'tanggal_selesai' => today()->subDays(40)->toDateString(),
        ]);
        $sickStudent = Siswa::factory()->create(['nama' => 'Siswa Sakit Hari Ini']);
        $oldStudent = Siswa::factory()->create(['nama' => 'Siswa Periode Lama']);
        $unapprovedStudent = Siswa::factory()->create(['nama' => 'Siswa Belum Disahkan']);
        Penempatan::factory()->create([
            'siswa_id' => $sickStudent->id,
            'periode_pkl_id' => $activePeriod->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $oldStudent->id,
            'periode_pkl_id' => $oldPeriod->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $unapprovedStudent->id,
            'periode_pkl_id' => $activePeriod->id,
            'status' => 'menunggu_persetujuan',
        ]);
        Absensi::query()->create([
            'siswa_id' => $sickStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Sakit',
            'kondisi' => 'baik',
        ]);
        Absensi::query()->create([
            'siswa_id' => $oldStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
            'kondisi' => 'ada_kendala',
        ]);
        Absensi::query()->create([
            'siswa_id' => $unapprovedStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Sakit',
            'kondisi' => 'kurang_sehat',
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.monitoring'))
            ->assertOk()
            ->assertSeeText('Siswa Sakit Hari Ini')
            ->assertSeeText('Sakit')
            ->assertSeeText('0 Izin • 1 Sakit')
            ->assertDontSeeText('Siswa Periode Lama')
            ->assertDontSeeText('Siswa Belum Disahkan');
    }

    public function test_head_sees_real_student_grades_only_after_the_period_is_released(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'nilai_dirilis' => false,
        ]);
        $student = Siswa::factory()->create(['nama' => 'Siswa Nilai Aktual']);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'penilai' => 'Industri',
            'nilai_teknis' => 80,
            'nilai_non_teknis' => 70,
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'penilai' => 'Guru',
            'nilai_teknis' => 90,
            'nilai_non_teknis' => 80,
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.penilaian'))
            ->assertOk()
            ->assertSeeText('Nilai periode ini belum dirilis')
            ->assertDontSeeText('80,0')
            ->assertDontSeeText('81,0');

        $period->update(['nilai_dirilis' => true]);

        $this->get(route('kepsek.penilaian'))
            ->assertOk()
            ->assertSeeText('85,0')
            ->assertSeeText('75,0')
            ->assertSeeText('Nilai akhir resmi belum tersedia')
            ->assertSeeText('bukan nilai akhir atau status kelulusan')
            ->assertDontSeeText('81,0');
    }

    public function test_grade_recap_only_lists_students_with_approved_placements(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $period = PeriodePkl::factory()->create(['status' => 'berjalan']);
        $approvedStudent = Siswa::factory()->create(['nama' => 'Siswa Penempatan Disetujui']);
        $waitingStudent = Siswa::factory()->create(['nama' => 'Siswa Menunggu Konfirmasi']);
        $rejectedStudent = Siswa::factory()->create(['nama' => 'Siswa Penempatan Ditolak']);

        Penempatan::factory()->create([
            'siswa_id' => $approvedStudent->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $waitingStudent->id,
            'periode_pkl_id' => $period->id,
            'status' => 'menunggu_dudi',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $rejectedStudent->id,
            'periode_pkl_id' => $period->id,
            'status' => 'ditolak',
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.penilaian'))
            ->assertOk()
            ->assertSeeText('Siswa Penempatan Disetujui')
            ->assertDontSeeText('Siswa Menunggu Konfirmasi')
            ->assertDontSeeText('Siswa Penempatan Ditolak');
    }

    public function test_student_detail_shows_period_data_and_rejects_other_roles(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'nilai_dirilis' => true,
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $dudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Detail PKL']);
        $student = Siswa::factory()->create(['nama' => 'Siswa Detail PKL']);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);
        Absensi::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
            'kondisi' => 'baik',
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Logbook Siswa Detail',
            'status' => 'Disetujui',
            'is_draft' => false,
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'penempatan_id' => $student->penempatans()->first()->id,
            'kategori' => 'Apresiasi',
            'judul' => 'Umpan balik untuk detail siswa',
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'penilai' => 'Guru',
            'nilai_teknis' => 88,
            'nilai_non_teknis' => 92,
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.siswa', $student))
            ->assertOk()
            ->assertSeeText('Mitra Detail PKL')
            ->assertSeeText('Logbook Siswa Detail')
            ->assertSeeText('Umpan balik untuk detail siswa')
            ->assertSeeText('88 · Nonteknis 92');

        $this->actingAs(User::factory()->create(['peran' => 'siswa']))
            ->get(route('kepsek.siswa', $student))
            ->assertForbidden();
    }

    public function test_partner_capacity_uses_current_period_quotas_and_placements(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $activePeriod = PeriodePkl::factory()->create([
            'tahun_ajaran' => '2026/2027',
            'status' => 'berjalan',
        ]);
        $oldPeriod = PeriodePkl::factory()->create([
            'tahun_ajaran' => '2025/2026',
            'status' => 'selesai',
        ]);
        $dudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Kuota Aktif', 'kuota' => 99]);
        DudiSekolah::query()->create([
            'sekolah_id' => $activePeriod->sekolah_id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $activePeriod->sekolah_id,
        ]);
        DudiKuota::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $activePeriod->id,
            'kuota' => 8,
        ]);
        DudiKuota::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $oldPeriod->id,
            'kuota' => 60,
        ]);
        Penempatan::factory()->count(2)->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $activePeriod->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $activePeriod->id,
            'status' => 'ditolak',
        ]);
        Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $oldPeriod->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.mitra'))
            ->assertOk()
            ->assertSeeText('2026/2027')
            ->assertSeeText('8')
            ->assertSeeText('2 Siswa')
            ->assertDontSeeText('60 Siswa');
    }

    public function test_admin_placement_change_keeps_an_auditable_reason(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $oldDudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Sebelumnya']);
        $newDudi = Dudi::factory()->create([
            'nama_dudi' => 'Mitra Pengganti',
            'jurusan' => 'RPL',
        ]);
        $guruUser = User::factory()->create(['peran' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $guruUser->id,
            'nama' => 'Guru Penguji',
        ]);
        $student = Siswa::factory()->create([
            'jurusan' => 'RPL',
            'guru_id' => $guru->id,
        ]);
        DudiKuota::factory()->create([
            'dudi_id' => $newDudi->id,
            'periode_pkl_id' => $period->id,
            'kuota' => 10,
        ]);
        $placement = Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $oldDudi->id,
            'status' => 'disetujui',
        ]);
        DudiSekolah::query()->create([
            'sekolah_id' => $placement->sekolah_id,
            'dudi_id' => $newDudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $placement->sekolah_id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.penempatan.pindah-dudi'), [
                'siswa_ids' => [$student->id],
                'dudi_id' => $newDudi->id,
                'alasan' => 'Mitra sebelumnya tidak dapat menerima siswa.',
            ])
            ->assertRedirect(route('admin.manajemen-siswa'));

        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'dudi_id' => $newDudi->id,
            'status' => 'menunggu_dudi',
            'alasan_perubahan' => 'Mitra sebelumnya tidak dapat menerima siswa.',
        ]);
        $this->assertDatabaseHas('siswas', [
            'id' => $student->id,
            'dudi_id' => null,
        ]);
        $this->assertDatabaseHas('penempatan_histories', [
            'penempatan_id' => $placement->id,
            'user_id' => $admin->id,
            'aksi' => 'diubah',
            'dudi_sebelum_id' => $oldDudi->id,
            'dudi_sesudah_id' => $newDudi->id,
            'status_sesudah' => 'menunggu_dudi',
            'alasan' => 'Mitra sebelumnya tidak dapat menerima siswa.',
        ]);
    }
}

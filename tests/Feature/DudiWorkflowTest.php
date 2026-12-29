<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\PilihanMitra;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DudiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dudi_can_accept_its_own_pending_placement(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);

        $response = $this->actingAs($user)
            ->from(route('dudi.penempatan'))
            ->post(route('dudi.penempatan.accept', $placement));

        $response->assertRedirect(route('dudi.penempatan'));
        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'status' => 'menunggu_persetujuan',
            'catatan_penolakan' => null,
        ]);
        $this->assertNotNull($placement->fresh()->dudi_dikonfirmasi_pada);
    }

    public function test_dudi_cannot_decide_another_partners_placement(): void
    {
        $user = $this->createDudiUser(Dudi::factory()->create());
        $placement = Penempatan::factory()->create(['status' => 'menunggu_dudi']);

        $response = $this->actingAs($user)
            ->post(route('dudi.penempatan.accept', $placement));

        $response->assertForbidden();
        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'status' => 'menunggu_dudi',
        ]);
    }

    public function test_dudi_rejection_requires_a_reason_and_marks_the_placement_unassigned(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);

        $this->actingAs($user)
            ->from(route('dudi.penempatan'))
            ->post(route('dudi.penempatan.reject', $placement))
            ->assertSessionHasErrors([
                'catatan_penolakan' => 'Alasan penolakan wajib diisi.',
            ]);

        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'status' => 'menunggu_dudi',
        ]);

        $this->actingAs($user)
            ->from(route('dudi.penempatan'))
            ->post(route('dudi.penempatan.reject', $placement), [
                'catatan_penolakan' => 'Kuota penempatan telah terpenuhi.',
            ])
            ->assertRedirect(route('dudi.penempatan'));

        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'status' => 'ditolak',
            'catatan_penolakan' => 'Kuota penempatan telah terpenuhi.',
        ]);
    }

    public function test_admin_can_reassign_a_student_after_dudi_rejection(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $dudi = Dudi::factory()->create(['jurusan' => 'RPL']);
        $schoolId = app(TenantContext::class)->sekolahId();
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $schoolId,
        ]);
        $periode = PeriodePkl::factory()->create(['status' => 'pengajuan']);
        $guruUser = User::factory()->create(['peran' => 'guru']);
        $guru = Guru::query()->create(['user_id' => $guruUser->id, 'nama' => 'Guru Penguji']);
        $siswa = Siswa::factory()->create(['jurusan' => 'RPL']);
        DudiKuota::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $periode->id,
            'kuota' => 1,
        ]);
        PilihanMitra::query()->create([
            'siswa_id' => $siswa->id,
            'periode_pkl_id' => $periode->id,
            'dudi_id' => $dudi->id,
            'prioritas' => 1,
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $siswa->id,
            'periode_pkl_id' => $periode->id,
            'dudi_id' => $dudi->id,
            'status' => 'ditolak',
        ]);

        $response = $this->actingAs($admin)->postJson(
            route('admin.penempatan.store', $periode),
            ['siswa_id' => $siswa->id, 'dudi_id' => $dudi->id, 'guru_id' => $guru->id]
        );

        $response->assertCreated()->assertJsonPath('status', 'menunggu_dudi');
        $this->assertDatabaseCount('penempatans', 2);
    }

    public function test_head_cannot_approve_before_dudi_confirms_placement(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $placement = Penempatan::factory()->create(['status' => 'menunggu_dudi']);

        $this->actingAs($head)
            ->post(route('kepsek.penempatan.setujui'), [
                'action' => 'single',
                'penempatan_id' => $placement->id,
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'status' => 'menunggu_dudi',
        ]);
    }

    public function test_feedback_for_a_school_does_not_require_a_student(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);

        $response = $this->actingAs($user)
            ->from(route('dudi.feedback'))
            ->post(route('dudi.feedback.store'), [
                'kategori' => 'Masukan untuk sekolah',
                'sekolah_id' => app(TenantContext::class)->sekolahId(),
                'judul' => 'Saran pembekalan siswa',
                'deskripsi' => 'Tambahkan pembekalan keselamatan kerja sebelum periode PKL dimulai.',
            ]);

        $response->assertRedirect(route('dudi.feedback'));
        $this->assertDatabaseHas('dudi_feedback', [
            'dudi_id' => $dudi->id,
            'siswa_id' => null,
            'kategori' => 'Masukan untuk sekolah',
            'status' => 'baru',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.feedback'))
            ->assertOk()
            ->assertSee('Masukan untuk sekolah')
            ->assertSee('Status tindak lanjut')
            ->assertDontSee('Periode PKL')
            ->assertDontSee('name="periode_pkl_id"', false);
    }

    public function test_feedback_for_an_assigned_student_records_placement_and_violation_severity(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($user)
            ->from(route('dudi.feedback'))
            ->post(route('dudi.feedback.store'), [
                'siswa_id' => $placement->siswa_id,
                'kategori' => 'Pelanggaran',
                'tingkat' => 'berat',
                'judul' => 'Pelanggaran keselamatan kerja',
                'deskripsi' => 'Siswa tidak menggunakan perlengkapan keselamatan yang diwajibkan.',
            ]);

        $response->assertRedirect(route('dudi.feedback'));
        $this->assertDatabaseHas('dudi_feedback', [
            'dudi_id' => $dudi->id,
            'penempatan_id' => $placement->id,
            'siswa_id' => $placement->siswa_id,
            'kategori' => 'Pelanggaran',
            'tingkat' => 'berat',
            'status' => 'baru',
        ]);
    }

    public function test_dudi_cannot_submit_feedback_about_another_partners_student(): void
    {
        $user = $this->createDudiUser(Dudi::factory()->create());
        $placement = Penempatan::factory()->create(['status' => 'disetujui']);

        $this->actingAs($user)
            ->from(route('dudi.feedback'))
            ->post(route('dudi.feedback.store'), [
                'siswa_id' => $placement->siswa_id,
                'kategori' => 'Apresiasi',
                'judul' => 'Kinerja baik',
                'deskripsi' => 'Siswa menyelesaikan tugas dengan teliti dan tepat waktu.',
            ])
            ->assertSessionHasErrors('siswa_id');

        $this->assertDatabaseCount('dudi_feedback', 0);
    }

    public function test_dudi_can_view_pending_placement_decisions(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.penempatan'))
            ->assertOk()
            ->assertSee($placement->siswa->nama)
            ->assertSee('Menunggu konfirmasi DUDI')
            ->assertSee('Alasan penolakan wajib diisi');
    }

    public function test_dudi_feedback_pelanggaran_requires_a_severity(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($user)
            ->from(route('dudi.feedback'))
            ->post(route('dudi.feedback.store'), [
                'penempatan_id' => $placement->id,
                'kategori' => 'Pelanggaran',
                'judul' => 'Pelanggaran tata tertib',
                'deskripsi' => 'Siswa meninggalkan area kerja tanpa izin pembimbing.',
            ]);

        $response->assertSessionHasErrors([
            'tingkat' => 'Tingkat pelanggaran wajib dipilih.',
        ]);
        $this->assertDatabaseCount('dudi_feedback', 0);
    }

    public function test_dudi_can_view_checkins_for_its_assigned_students(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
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
            'jam_masuk' => '08:15:00',
            'status' => 'Hadir',
            'lokasi' => 'Gerbang utama',
        ]);

        $response = $this->actingAs($user)->get(route('dudi.dashboard'));

        $response->assertOk();
        $response->assertSee('Check-in Siswa Hari Ini');
        $response->assertSee('Gerbang utama');
    }

    public function test_legacy_logbook_reject_route_requests_a_revision_note(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $placement->update(['periode_pkl_id' => $period->id]);
        $journal = Jurnal::query()->create([
            'sekolah_id' => $placement->sekolah_id,
            'siswa_id' => $placement->siswa_id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Membantu pemeriksaan stok barang.',
            'status' => 'Pending',
        ]);

        $response = $this->actingAs($user)
            ->from(route('dudi.logbook'))
            ->post(route('dudi.logbook.reject', $journal));

        $response->assertSessionHasErrors([
            'catatan_pembimbing' => 'Catatan revisi wajib diisi agar siswa mengetahui bagian yang perlu diperbaiki.',
        ]);

        $this->assertDatabaseHas('jurnals', [
            'id' => $journal->id,
            'status' => 'Pending',
        ]);
    }

    public function test_dudi_account_can_change_its_display_name_but_not_the_shared_profile(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);

        $this->actingAs($user)
            ->put(route('dudi.pengaturan.update'), [
                'name' => 'Pembimbing Baru',
                'nama_dudi' => 'Mitra Industri Baru',
                'alamat' => 'Jalan Industri Nomor 10',
                'pimpinan' => 'Pimpinan Baru',
                'kontak' => '08123456789',
            ])
            ->assertRedirect(route('dudi.pengaturan'));

        $this->assertDatabaseMissing('dudi_profile_histories', ['dudi_id' => $dudi->id, 'user_id' => $user->id]);
        $this->assertSame($dudi->nama_dudi, $dudi->fresh()->nama_dudi);
        $this->assertSame($dudi->alamat, $dudi->fresh()->alamat);
        $this->assertSame('Pembimbing Baru', $user->fresh()->name);

        $this->actingAs($user)
            ->get(route('dudi.pengaturan'))
            ->assertOk()
            ->assertSee('Riwayat perubahan profil')
            ->assertSee('Pembimbing Baru');
    }

    public function test_dudi_office_location_accepts_gps_accuracy_up_to_100_meters(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);

        $this->actingAs($user)
            ->put(route('dudi.pengaturan.lokasi'), [
                'latitude' => 1.1298,
                'longitude' => 104.0531,
                'source' => 'gps',
                'accuracy_meters' => 100,
            ])
            ->assertRedirect(route('dudi.pengaturan'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('dudi_locations', [
            'dudi_id' => $dudi->id,
            'accuracy_meters' => 100,
        ]);

        $this->actingAs($user)
            ->from(route('dudi.pengaturan'))
            ->put(route('dudi.pengaturan.lokasi'), [
                'latitude' => 1.1298,
                'longitude' => 104.0531,
                'source' => 'gps',
                'accuracy_meters' => 101,
            ])
            ->assertRedirect(route('dudi.pengaturan'))
            ->assertSessionHasErrors('accuracy_meters');
    }

    private function createDudiUser(Dudi $dudi): User
    {
        $schoolId = (int) app(TenantContext::class)->sekolahId();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolId])->save();
        DudiSekolah::query()->firstOrCreate(
            ['sekolah_id' => $schoolId, 'dudi_id' => $dudi->id],
            ['status' => 'aktif', 'tanggal' => today()->toDateString(), 'dibuat_oleh' => $schoolId],
        );
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($user);

        return $user;
    }
}

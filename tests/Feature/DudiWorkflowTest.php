<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\PilihanMitra;
use App\Models\SertifikatDudi;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            ->post(route('dudi.penempatan.accept', $placement), $this->schedulePayload());

        $response->assertRedirect(route('dudi.penempatan'));
        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'status' => 'menunggu_persetujuan',
            'catatan_penolakan' => null,
        ]);
        $this->assertNotNull($placement->fresh()->dudi_dikonfirmasi_pada);
        $this->assertSame([1, 3, 5], $placement->fresh()->hari_kerja);
        $this->assertSame('08:00', substr($placement->fresh()->jam_masuk, 0, 5));
        $this->assertSame('17:00', substr($placement->fresh()->jam_pulang, 0, 5));
        $this->assertSame('Gunakan perlengkapan keselamatan.', $placement->fresh()->catatan_kerja);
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

    public function test_dudi_process_page_shows_the_student_profile_and_hides_other_partners_placements(): void
    {
        $ownDudi = Dudi::factory()->create();
        $ownUser = $this->createDudiUser($ownDudi);
        $ownPlacement = Penempatan::factory()->create([
            'dudi_id' => $ownDudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $ownPlacement->siswa()->update([
            'nis' => '1234567890',
            'jurusan' => 'RPL',
            'asal_sekolah' => 'SMK Negeri Contoh',
        ]);
        $otherPlacement = Penempatan::factory()->create(['status' => 'menunggu_dudi']);

        $this->actingAs($ownUser)
            ->get(route('dudi.penempatan.process', $ownPlacement))
            ->assertOk()
            ->assertSee('1234567890')
            ->assertSee('RPL')
            ->assertSee('SMK Negeri Contoh')
            ->assertSee('Simpan & Terima Siswa');

        $this->actingAs($ownUser)
            ->get(route('dudi.penempatan.process', $otherPlacement))
            ->assertNotFound();
    }

    public function test_dudi_acceptance_requires_a_complete_valid_work_schedule(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);

        $this->actingAs($user)
            ->from(route('dudi.penempatan.process', $placement))
            ->post(route('dudi.penempatan.accept', $placement), [
                'hari_kerja' => [],
                'jam_masuk' => '17:00',
                'jam_pulang' => '08:00',
            ])
            ->assertSessionHasErrors([
                'hari_kerja' => 'Pilih minimal satu hari kerja.',
                'jam_pulang' => 'Jam pulang harus setelah jam masuk.',
            ]);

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

    public function test_admin_placement_change_requires_partner_and_head_approval_before_publishing_dudi(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $studentUser = User::factory()->create(['peran' => 'siswa']);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $guruUser = User::factory()->create(['peran' => 'guru']);
        $guru = Guru::query()->create(['user_id' => $guruUser->id, 'nama' => 'Guru Pembimbing']);
        $oldDudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Sebelumnya', 'jurusan' => 'RPL']);
        $newDudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Pengganti', 'jurusan' => 'RPL']);
        DudiKuota::factory()->create([
            'dudi_id' => $newDudi->id,
            'periode_pkl_id' => $period->id,
            'kuota' => 2,
        ]);
        $existingStudent = Siswa::factory()->create([
            'user_id' => $studentUser->id,
            'dudi_id' => $oldDudi->id,
            'guru_id' => $guru->id,
            'jurusan' => 'RPL',
        ]);
        $newStudent = Siswa::factory()->create(['guru_id' => $guru->id, 'jurusan' => 'RPL']);
        $existingPlacement = Penempatan::factory()->create([
            'siswa_id' => $existingStudent->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $oldDudi->id,
            'status' => 'disetujui',
        ]);
        DudiSekolah::query()->create([
            'sekolah_id' => $existingPlacement->sekolah_id,
            'dudi_id' => $newDudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $existingPlacement->sekolah_id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.penempatan.pindah-dudi'), [
                'siswa_ids' => [$existingStudent->id, $newStudent->id],
                'dudi_id' => $newDudi->id,
                'alasan' => 'Penempatan perlu disesuaikan.',
            ])
            ->assertRedirect(route('admin.manajemen-siswa'));

        $newPlacement = Penempatan::query()
            ->where('siswa_id', $newStudent->id)
            ->where('periode_pkl_id', $period->id)
            ->firstOrFail();
        $this->assertDatabaseHas('penempatans', [
            'id' => $existingPlacement->id,
            'dudi_id' => $newDudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $this->assertDatabaseHas('penempatans', [
            'id' => $newPlacement->id,
            'dudi_id' => $newDudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $this->assertDatabaseHas('siswas', [
            'id' => $existingStudent->id,
            'dudi_id' => null,
        ]);
        $this->assertDatabaseHas('siswas', [
            'id' => $newStudent->id,
            'dudi_id' => null,
        ]);

        $this->actingAs($studentUser)
            ->get(route('siswa.penempatan'))
            ->assertOk()
            ->assertDontSeeText('Mitra Sebelumnya')
            ->assertDontSeeText('Mitra Pengganti');

        $dudiUser = $this->createDudiUser($newDudi);
        $this->actingAs($dudiUser)
            ->post(route('dudi.penempatan.accept', $existingPlacement), $this->schedulePayload())
            ->assertRedirect();
        $this->actingAs($dudiUser)
            ->post(route('dudi.penempatan.accept', $newPlacement), $this->schedulePayload())
            ->assertRedirect();

        $this->actingAs($head)
            ->post(route('kepsek.penempatan.setujui'), ['action' => 'all'])
            ->assertRedirect();

        $this->assertDatabaseHas('penempatans', [
            'id' => $existingPlacement->id,
            'status' => 'disetujui',
        ]);
        $this->assertDatabaseHas('siswas', [
            'id' => $existingStudent->id,
            'dudi_id' => $newDudi->id,
        ]);
        $this->assertDatabaseHas('siswas', [
            'id' => $newStudent->id,
            'dudi_id' => $newDudi->id,
        ]);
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
            ->assertSee('Alasan penolakan wajib diisi')
            ->assertSee('Proses / Setujui Penempatan');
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

    public function test_dashboard_shows_the_number_of_students_whose_industry_assessment_is_missing(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $assessedStudent = Siswa::factory()->create();
        $unassessedStudent = Siswa::factory()->create();
        Penempatan::factory()->create([
            'siswa_id' => $assessedStudent->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $unassessedStudent->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        Penilaian::query()->create([
            'siswa_id' => $assessedStudent->id,
            'periode_pkl_id' => $period->id,
            'penilai' => 'Industri',
            'nilai_teknis' => 80,
            'nilai_non_teknis' => 90,
        ]);

        $this->actingAs($user)
            ->get(route('dudi.dashboard'))
            ->assertOk()
            ->assertSeeText('Nilai Belum Diisi')
            ->assertSeeText('Perlu diisi oleh pihak industri')
            ->assertSee('href="'.route('dudi.penilaian').'" aria-label="Siswa Bimbingan: 2"', false)
            ->assertSee('href="'.route('dudi.logbook').'" aria-label="Logbook Menunggu: 0"', false)
            ->assertSee('href="'.route('dudi.penilaian').'" aria-label="Nilai Belum Diisi: 1"', false)
            ->assertSee('href="'.route('dudi.kehadiran').'" aria-label="Hadir Hari Ini: 0"', false);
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

    public function test_dudi_certificates_only_list_and_accept_students_with_approved_placements(): void
    {
        Storage::fake('local');
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $approvedStudent = Siswa::factory()->create(['nama' => 'Siswa Sertifikat Disetujui']);
        $pendingStudent = Siswa::factory()->create(['nama' => 'Siswa Sertifikat Menunggu']);
        Penempatan::factory()->create([
            'siswa_id' => $approvedStudent->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $pendingStudent->id,
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $pendingCertificate = SertifikatDudi::query()->create([
            'sekolah_id' => $approvedStudent->sekolah_id,
            'siswa_id' => $pendingStudent->id,
            'dudi_id' => $dudi->id,
            'uploaded_by' => $user->id,
            'nomor' => 'CERT-PENDING',
            'halaman_depan' => 'sertifikat-dudi/pending-depan.pdf',
            'halaman_belakang' => 'sertifikat-dudi/pending-belakang.pdf',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.sertifikat'))
            ->assertOk()
            ->assertSee('Siswa Sertifikat Disetujui')
            ->assertDontSee('Siswa Sertifikat Menunggu')
            ->assertDontSee('CERT-PENDING');

        $this->get(route('sertifikat.file', [$pendingCertificate, 'depan']))
            ->assertForbidden();

        $this->from(route('dudi.sertifikat'))
            ->post(route('dudi.sertifikat.store'), [
                'siswa_id' => $pendingStudent->id,
                'halaman_depan' => UploadedFile::fake()->create('depan.pdf', 100, 'application/pdf'),
                'halaman_belakang' => UploadedFile::fake()->create('belakang.pdf', 100, 'application/pdf'),
            ])
            ->assertNotFound();

        $this->from(route('dudi.sertifikat'))
            ->post(route('dudi.sertifikat.store'), [
                'siswa_id' => $approvedStudent->id,
                'nomor' => 'CERT-APPROVED',
                'halaman_depan' => UploadedFile::fake()->create('depan.pdf', 100, 'application/pdf'),
                'halaman_belakang' => UploadedFile::fake()->create('belakang.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('dudi.sertifikat'));

        $this->assertDatabaseHas('sertifikat_dudi', [
            'siswa_id' => $approvedStudent->id,
            'dudi_id' => $dudi->id,
            'nomor' => 'CERT-APPROVED',
        ]);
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

    /**
     * @return array{hari_kerja: array<int>, jam_masuk: string, jam_pulang: string, catatan_kerja: string}
     */
    private function schedulePayload(): array
    {
        return [
            'hari_kerja' => [1, 3, 5],
            'jam_masuk' => '08:00',
            'jam_pulang' => '17:00',
            'catatan_kerja' => 'Gunakan perlengkapan keselamatan.',
        ];
    }
}

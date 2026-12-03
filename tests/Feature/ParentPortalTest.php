<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\Jurnal;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_pages_only_show_linked_children_and_use_recorded_attendance_and_journals(): void
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $student = Siswa::factory()->create(['nama' => 'Anak Terhubung']);
        $unrelatedStudent = Siswa::factory()->create(['nama' => 'Anak Tidak Terhubung']);
        OrangTua::query()->create([
            'user_id' => $parent->id,
            'siswa_id' => $student->id,
            'nama_wali' => 'Wali Tercatat',
        ]);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(30)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]);
        $dudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Aktual']);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
        ]);
        Absensi::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:05:00',
            'status' => 'Hadir',
            'kondisi' => 'baik',
            'catatan' => 'Catatan internal tidak boleh ditampilkan',
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->subDay()->toDateString(),
            'kegiatan' => 'Kegiatan jurnal yang disetujui',
            'hasil' => 'Hasil jurnal yang disetujui',
            'status' => 'Disetujui',
            'is_draft' => false,
            'catatan_pembimbing' => 'Catatan pembimbing internal',
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->subDays(2)->toDateString(),
            'kegiatan' => 'Isi jurnal yang masih menunggu',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->subDays(3)->toDateString(),
            'kegiatan' => 'Isi draf internal',
            'status' => 'Pending',
            'is_draft' => true,
        ]);

        $this->actingAs($parent);

        foreach ([
            'orangtua.dashboard',
            'orangtua.kehadiran',
            'orangtua.logbook',
            'orangtua.penilaian',
            'orangtua.mitra',
            'orangtua.pengaturan',
        ] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('Anak Terhubung')
                ->assertDontSee('Anak Tidak Terhubung');
        }

        $this->get(route('orangtua.dashboard'))
            ->assertSee('50%', false);

        $this->get(route('orangtua.kehadiran'))
            ->assertSee('08:05')
            ->assertDontSee('Catatan internal tidak boleh ditampilkan');
        $this->get(route('orangtua.logbook'))
            ->assertSee('Kegiatan jurnal yang disetujui')
            ->assertSee('Hasil jurnal yang disetujui')
            ->assertDontSee('Isi jurnal yang masih menunggu')
            ->assertDontSee('Isi draf internal')
            ->assertDontSee('Catatan pembimbing internal');
    }

    public function test_parent_sees_only_feedback_allowed_by_category_and_follow_up_status(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $dudi = Dudi::factory()->create();
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Apresiasi',
            'judul' => 'Apresiasi langsung terlihat',
            'status' => 'baru',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Saran perbaikan',
            'judul' => 'Saran belum boleh terlihat',
            'status' => 'baru',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Pelanggaran',
            'judul' => 'Tindak lanjut sudah dimulai',
            'status' => 'sedang ditindaklanjuti',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Saran perbaikan',
            'judul' => 'Tindak lanjut sudah selesai',
            'status' => 'selesai',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Masukan untuk sekolah',
            'judul' => 'Masukan internal sekolah',
            'status' => 'baru',
        ]);
        $otherStudent = Siswa::factory()->create();
        DudiFeedback::factory()->create([
            'siswa_id' => $otherStudent->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Apresiasi',
            'judul' => 'Apresiasi anak lain',
            'status' => 'baru',
        ]);

        $this->actingAs($parent)
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee('Apresiasi langsung terlihat')
            ->assertSee('Tindak lanjut sudah dimulai')
            ->assertSee('Tindak lanjut sudah selesai')
            ->assertDontSee('Saran belum boleh terlihat')
            ->assertDontSee('Masukan internal sekolah')
            ->assertDontSee('Apresiasi anak lain');
    }

    public function test_parent_sees_assessment_scores_only_after_the_period_is_finished(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $inProgressPeriod = PeriodePkl::factory()->create([
            'status' => 'penilaian',
            'tanggal_mulai' => today()->subMonths(2)->toDateString(),
            'tanggal_selesai' => today()->addMonth()->toDateString(),
        ]);
        $finishedPeriod = PeriodePkl::factory()->create([
            'status' => 'selesai',
            'tanggal_mulai' => today()->subMonths(6)->toDateString(),
            'tanggal_selesai' => today()->subMonths(3)->toDateString(),
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $inProgressPeriod->id,
            'penilai' => 'Guru',
            'nilai_teknis' => 91,
            'nilai_non_teknis' => 92,
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $finishedPeriod->id,
            'penilai' => 'Guru',
            'nilai_teknis' => 73,
            'nilai_non_teknis' => 74,
        ]);

        $this->actingAs($parent)
            ->get(route('orangtua.penilaian', ['periode_id' => $inProgressPeriod->id]))
            ->assertOk()
            ->assertSee('Nilai belum dirilis')
            ->assertDontSee('91');

        $this->get(route('orangtua.penilaian', ['periode_id' => $finishedPeriod->id]))
            ->assertOk()
            ->assertSee('73')
            ->assertSee('74')
            ->assertDontSee('91');
    }

    public function test_parent_search_does_not_return_unapproved_or_unreviewed_student_data(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $period = PeriodePkl::factory()->create();
        $unapprovedDudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Tidak Disetujui Unik']);
        $student->update(['dudi_id' => $unapprovedDudi->id]);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $unapprovedDudi->id,
            'status' => 'menunggu_dudi',
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Rahasia logbook belum disetujui',
            'status' => 'Pending',
            'is_draft' => false,
        ]);

        $this->actingAs($parent)
            ->get(route('search', ['q' => 'Rahasia']))
            ->assertOk()
            ->assertDontSee('Rahasia logbook belum disetujui');

        $this->get(route('search', ['q' => 'Tidak Disetujui Unik']))
            ->assertOk()
            ->assertDontSee('Mitra Tidak Disetujui Unik');
    }

    public function test_non_parent_role_cannot_access_parent_pages(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);

        $this->actingAs($student)
            ->get(route('orangtua.dashboard'))
            ->assertForbidden();
    }

    public function test_public_parent_registration_cannot_link_a_student_using_only_their_nis(): void
    {
        $student = Siswa::factory()->create(['nis' => 'NIS-PRIV-001']);

        $this->post(route('register.store'), [
            'peran' => 'orang_tua',
            'username' => 'wali-terdaftar',
            'nama' => 'Wali Terdaftar',
            'email' => 'wali-terdaftar@example.test',
            'password' => 'Password-12345',
            'password_confirmation' => 'Password-12345',
            'nisn_anak' => $student->nis,
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Akun wali-terdaftar berhasil dibuat. Silakan hubungi admin sekolah untuk memverifikasi dan menghubungkan profil ananda.');

        $this->assertDatabaseHas('users', [
            'username' => 'wali-terdaftar',
            'peran' => 'orang_tua',
        ]);
        $this->assertDatabaseMissing('orang_tuas', [
            'user_id' => User::query()->where('username', 'wali-terdaftar')->value('id'),
            'siswa_id' => $student->id,
        ]);
    }

    public function test_admin_can_link_multiple_children_to_one_parent_account(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $firstStudent = Siswa::factory()->create(['nama' => 'Anak Pertama']);
        $secondStudent = Siswa::factory()->create(['nama' => 'Anak Kedua']);
        $firstProfile = OrangTua::query()->create([
            'siswa_id' => $firstStudent->id,
            'nama_wali' => $parent->name,
        ]);
        $secondProfile = OrangTua::query()->create([
            'siswa_id' => $secondStudent->id,
            'nama_wali' => $parent->name,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.profile.update', $parent), [
                'profile_type' => 'orang_tua',
                'profile_id' => $firstProfile->id,
            ])
            ->assertOk();

        $this->put(route('admin.users.profile.update', $parent), [
            'profile_type' => 'orang_tua',
            'profile_id' => $secondProfile->id,
        ])
            ->assertOk();

        $this->assertDatabaseHas('orang_tuas', [
            'id' => $firstProfile->id,
            'user_id' => $parent->id,
        ]);
        $this->assertDatabaseHas('orang_tuas', [
            'id' => $secondProfile->id,
            'user_id' => $parent->id,
        ]);

        $this->actingAs($parent)
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee('Anak Pertama')
            ->assertSee('Anak Kedua');
    }

    /**
     * @return array{parent: User, student: Siswa}
     */
    private function createParentWithStudent(): array
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $student = Siswa::factory()->create();

        OrangTua::query()->create([
            'user_id' => $parent->id,
            'siswa_id' => $student->id,
            'nama_wali' => $parent->name,
        ]);

        return [
            'parent' => $parent,
            'student' => $student,
        ];
    }
}

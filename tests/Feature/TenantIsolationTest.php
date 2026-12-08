<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Jurusan;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(TenantContext::class)->setSekolahId(null);
    }

    public function test_admin_cannot_view_edit_reset_or_deactivate_another_school_user(): void
    {
        $schoolA = $this->school('Sekolah A', '111111');
        $schoolB = $this->school('Sekolah B', '222222');
        $adminA = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $userB = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolB->id]);

        $this->actingAs($adminA)->get(route('admin.accounts.edit', $userB))->assertNotFound();
        $this->patch(route('admin.accounts.update', $userB), [
            'name' => 'Nama baru',
            'username' => 'nama-baru',
        ])->assertNotFound();
        $this->post(route('admin.accounts.reset-password', $userB))->assertNotFound();
        $this->patch(route('admin.accounts.status', $userB), ['aktif' => false])->assertNotFound();
    }

    public function test_teacher_cannot_open_other_school_journal_or_assess_its_student_by_id(): void
    {
        $schoolA = $this->school('Sekolah A', '333333');
        $schoolB = $this->school('Sekolah B', '444444');
        $teacherUser = User::factory()->create(['peran' => 'guru', 'sekolah_id' => $schoolA->id]);
        $teacher = Guru::query()->create([
            'user_id' => $teacherUser->id,
            'nip' => 'NIP-A',
            'nama' => 'Guru A',
            'sekolah_id' => $schoolA->id,
        ]);
        $student = Siswa::factory()->create([
            'sekolah_id' => $schoolB->id,
            'guru_id' => $teacher->id,
        ]);
        $journal = Jurnal::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Aktivitas siswa lintas tenant',
            'status' => 'Pending',
            'is_draft' => false,
        ]);

        $this->actingAs($teacherUser)
            ->post(route('guru.logbook.komentar', $journal), ['komentar_guru' => 'Catatan uji'])
            ->assertNotFound();
        $this->post(route('guru.penilaian.store', $student), [
            'nilai_teknis' => 80,
            'nilai_non_teknis' => 80,
        ])->assertNotFound();
    }

    public function test_principal_dashboard_counts_only_its_school(): void
    {
        $schoolA = $this->school('Sekolah A', '555555');
        $schoolB = $this->school('Sekolah B', '666666');
        $principal = User::factory()->create(['peran' => 'kepala_sekolah', 'sekolah_id' => $schoolA->id]);
        Siswa::factory()->create(['sekolah_id' => $schoolA->id]);
        Siswa::factory()->create(['sekolah_id' => $schoolB->id]);

        $this->actingAs($principal)->get(route('kepsek.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSiswa', 1);
    }

    public function test_parent_does_not_see_a_child_profile_from_another_school(): void
    {
        $schoolA = $this->school('Sekolah A', '777777');
        $schoolB = $this->school('Sekolah B', '888888');
        $parent = User::factory()->create(['peran' => 'orang_tua', 'sekolah_id' => $schoolA->id]);
        $student = Siswa::factory()->create(['sekolah_id' => $schoolB->id, 'nama' => 'Anak Sekolah B']);
        OrangTua::query()->create([
            'user_id' => $parent->id,
            'siswa_id' => $student->id,
            'nama_wali' => 'Wali Lintas Sekolah',
            'sekolah_id' => $schoolB->id,
        ]);

        $this->actingAs($parent)->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertDontSee('Anak Sekolah B');
    }

    public function test_active_tenant_scopes_jurusan_and_period_and_overrides_submitted_school_id(): void
    {
        $schoolA = $this->school('Sekolah A', '999991');
        $schoolB = $this->school('Sekolah B', '999992');
        $tenantContext = app(TenantContext::class);
        $tenantContext->setSekolahId(null);

        Jurusan::query()->create(['nama_jurusan' => 'Data A', 'sekolah_id' => $schoolA->id]);
        Jurusan::query()->create(['nama_jurusan' => 'Data B', 'sekolah_id' => $schoolB->id]);
        Jurusan::query()->create(['nama_jurusan' => 'RPL', 'sekolah_id' => $schoolA->id]);
        PeriodePkl::factory()->create(['tahun_ajaran' => 'A', 'sekolah_id' => $schoolA->id]);
        PeriodePkl::factory()->create(['tahun_ajaran' => 'B', 'sekolah_id' => $schoolB->id]);

        $tenantContext->setSekolahId((int) $schoolA->id);

        Jurusan::query()->create(['nama_jurusan' => 'Milik A', 'sekolah_id' => $schoolB->id]);
        PeriodePkl::factory()->create(['tahun_ajaran' => 'C', 'sekolah_id' => $schoolB->id]);
        $this->assertSame(['Data A', 'Milik A', 'RPL'], Jurusan::query()->orderBy('nama_jurusan')->pluck('nama_jurusan')->all());
        $this->assertSame(2, PeriodePkl::query()->count());
        $this->assertSame((int) $schoolA->id, Jurusan::query()->where('nama_jurusan', 'Milik A')->value('sekolah_id'));

        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'peran' => 'siswa',
            'name' => 'Siswa Tenant A',
            'username' => 'siswa-tenant-a',
            'password' => 'PasswordAman123',
            'nis' => 'NIS-TENANT-A',
            'kelas' => 'XI',
            'jurusan' => 'RPL',
            'sekolah_id' => $schoolB->id,
        ])->assertRedirect(route('admin.accounts.index'));
        $studentUser = User::query()->where('username', 'siswa-tenant-a')->firstOrFail();
        $this->assertSame((int) $schoolA->id, (int) $studentUser->sekolah_id);
        $this->assertSame((int) $schoolA->id, (int) $studentUser->siswa->sekolah_id);
    }

    public function test_school_roles_without_school_and_sessions_for_disabled_schools_are_rejected(): void
    {
        $school = $this->school('Sekolah Nonaktif', '999993', false);
        $userWithoutSchool = User::factory()->create(['peran' => 'admin', 'sekolah_id' => null]);
        $this->actingAs($userWithoutSchool)->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Akun ini belum terhubung ke sekolah. Hubungi administrator.');

        $user = User::factory()->create([
            'peran' => 'admin',
            'sekolah_id' => $school->id,
            'username' => 'admin-sekolah-nonaktif',
            'password' => Hash::make('PasswordAman123'),
        ]);
        $this->from(route('login'))->post(route('login.store'), [
            'peran' => $user->peran,
            'username' => $user->username,
            'password' => 'PasswordAman123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Role, username, atau password salah');

        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Sekolah akun ini tidak aktif. Hubungi administrator.');
    }

    public function test_null_tenant_context_leaves_school_models_unfiltered(): void
    {
        $schoolA = $this->school('Sekolah A', '999994');
        $schoolB = $this->school('Sekolah B', '999995');
        $tenantContext = app(TenantContext::class);
        $tenantContext->setSekolahId(null);

        Jurusan::query()->create(['nama_jurusan' => 'A', 'sekolah_id' => $schoolA->id]);
        Jurusan::query()->create(['nama_jurusan' => 'B', 'sekolah_id' => $schoolB->id]);

        $this->assertFalse($tenantContext->aktif());
        $this->assertSame(2, Jurusan::query()->count());
        $this->assertSame(0, DudiSekolah::query()->count());
    }

    public function test_dudi_helper_limits_records_to_active_partner_schools(): void
    {
        $schoolA = $this->school('Sekolah A', '999996');
        $schoolB = $this->school('Sekolah B', '999997');
        $schoolC = $this->school('Sekolah C', '999998');
        $dudi = Dudi::factory()->create();
        foreach ([[$schoolA, 'aktif'], [$schoolB, 'aktif'], [$schoolC, 'menunggu']] as [$school, $status]) {
            DudiSekolah::query()->create([
                'sekolah_id' => $school->id,
                'dudi_id' => $dudi->id,
                'status' => $status,
                'tanggal' => today()->toDateString(),
                'dibuat_oleh' => $school->id,
            ]);
        }

        $students = collect([$schoolA, $schoolB, $schoolC])->map(function (Sekolah $school) use ($dudi): Siswa {
            $student = Siswa::factory()->create(['sekolah_id' => $school->id]);
            $period = PeriodePkl::factory()->create(['sekolah_id' => $school->id]);
            $placement = Penempatan::query()->create([
                'sekolah_id' => $school->id,
                'siswa_id' => $student->id,
                'periode_pkl_id' => $period->id,
                'dudi_id' => $dudi->id,
                'status' => 'disetujui',
            ]);
            Jurnal::query()->create([
                'sekolah_id' => $school->id,
                'siswa_id' => $student->id,
                'tanggal' => today()->toDateString(),
                'kegiatan' => 'Kegiatan uji',
                'status' => 'Pending',
                'is_draft' => false,
            ]);
            Absensi::query()->create([
                'sekolah_id' => $school->id,
                'siswa_id' => $student->id,
                'tanggal' => today()->toDateString(),
                'status' => 'Hadir',
            ]);

            return $student;
        });
        $unplacedStudent = Siswa::factory()->create(['sekolah_id' => $schoolA->id]);
        Jurnal::query()->create([
            'sekolah_id' => $schoolA->id,
            'siswa_id' => $unplacedStudent->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Kegiatan siswa tanpa penempatan',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        Absensi::query()->create([
            'sekolah_id' => $schoolA->id,
            'siswa_id' => $unplacedStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
        ]);

        $this->assertSame(2, Penempatan::query()->forDudi($dudi->id)->count());
        $this->assertSame(3, Siswa::query()->forDudi($dudi->id)->count());
        $this->assertSame(3, Jurnal::query()->forDudi($dudi->id)->count());
        $this->assertSame(3, Absensi::query()->forDudi($dudi->id)->count());
        $this->assertCount(3, $students);
    }

    private function school(string $name, string $npsn, bool $active = true): Sekolah
    {
        return Sekolah::query()->create([
            'nama_sekolah' => $name,
            'npsn' => $npsn,
            'aktif' => $active,
        ]);
    }
}

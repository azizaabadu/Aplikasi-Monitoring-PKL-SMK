<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_one_complete_illustration_panel_without_merge_artifacts(): void
    {
        $response = $this->get(route('login'));
        $html = (string) $response->getContent();

        $response->assertOk()
            ->assertSee('Selamat Datang Kembali!')
            ->assertDontSee('fitur-ui-siswa');

        $this->assertSame(1, substr_count($html, '<section aria-label="Portal Monitoring Vokasi untuk siswa SMK"'));
        $this->assertSame(1, substr_count($html, '<svg viewBox="0 0 480 350"'));
    }

    public function test_user_can_login_with_the_selected_role(): void
    {
        User::factory()->create([
            'username' => 'adminuji',
            'password' => Hash::make('RahasiaAman123'),
            'peran' => 'admin',
        ]);

        $this->post(route('login.store'), [
            'peran' => 'admin',
            'username' => 'adminuji',
            'password' => 'RahasiaAman123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_credentials_with_the_wrong_role_return_a_generic_error(): void
    {
        User::factory()->create([
            'username' => 'akunaktif',
            'password' => Hash::make('RahasiaAman123'),
            'peran' => 'siswa',
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'peran' => 'admin',
            'username' => 'akunaktif',
            'password' => 'RahasiaAman123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Role, username, atau password salah');
    }

    public function test_inactive_account_returns_the_same_generic_login_error(): void
    {
        User::factory()->create([
            'username' => 'nonaktif',
            'password' => Hash::make('RahasiaAman123'),
            'peran' => 'siswa',
            'aktif' => false,
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'peran' => 'siswa',
            'username' => 'nonaktif',
            'password' => 'RahasiaAman123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Role, username, atau password salah');
    }

    public function test_each_registration_creates_a_school_and_admin_with_the_configured_code(): void
    {
        Config::set('auth.admin_registration_code', 'kode-uji-kuat');

        $this->get(route('register'))->assertOk()->assertSee('Daftarkan Sekolah');
        $this->from(route('register'))->post(route('register.store'), array_merge(
            $this->registrationPayload('11112222', 'adminpertama'),
            ['registration_code' => 'salah']
        ))->assertRedirect(route('register'))->assertSessionHasErrors('registration_code');
        $this->assertDatabaseMissing('sekolahs', ['npsn' => '11112222']);

        $this->post(route('register.store'), array_merge(
            $this->registrationPayload('11112222', 'adminpertama'),
            ['registration_code' => 'kode-uji-kuat']
        ))->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sekolah dan akun admin berhasil dibuat. Silakan masuk.');

        $school = Sekolah::query()->where('npsn', '11112222')->firstOrFail();
        $user = User::query()->where('username', 'adminpertama')->firstOrFail();
        $this->assertSame((int) $school->id, (int) $user->sekolah_id);
        $this->assertTrue($school->aktif);
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'username' => 'adminpertama',
            'peran' => 'admin',
            'email' => null,
            'sekolah_id' => $school->id,
        ]);
        $this->assertTrue(Hash::check('PasswordUji123', $user->password));
        $this->get(route('login'))
            ->assertOk()
            ->assertViewHas('canRegisterAdmin', true)
            ->assertSee('admin-registration-tab-template')
            ->assertSee('Daftarkan sekolah dan akun admin');

        $this->post(route('register.store'), array_merge(
            $this->registrationPayload('33334444', 'adminkedua'),
            ['registration_code' => 'kode-uji-kuat']
        ))->assertRedirect(route('login'));
        $this->assertDatabaseHas('sekolahs', ['npsn' => '33334444']);
        $this->assertDatabaseHas('users', ['username' => 'adminkedua', 'peran' => 'admin']);
    }

    public function test_duplicate_username_does_not_leave_an_orphan_school(): void
    {
        Config::set('auth.admin_registration_code', 'kode-uji-kuat');
        User::factory()->create(['username' => 'sudah-dipakai']);
        $schoolCount = Sekolah::query()->count();

        $this->from(route('register'))->post(route('register.store'), array_merge(
            $this->registrationPayload('55556666', 'sudah-dipakai'),
            ['registration_code' => 'kode-uji-kuat']
        ))->assertRedirect(route('register'))->assertSessionHasErrors('username');

        $this->assertSame($schoolCount, Sekolah::query()->count());
        $this->assertDatabaseMissing('sekolahs', ['npsn' => '55556666']);
    }

    public function test_duplicate_npsn_is_rejected_without_creating_an_admin(): void
    {
        Config::set('auth.admin_registration_code', 'kode-uji-kuat');
        Sekolah::query()->create(['nama_sekolah' => 'Sekolah Sudah Ada', 'npsn' => '77778888', 'aktif' => true]);

        $this->from(route('register'))->post(route('register.store'), array_merge(
            $this->registrationPayload('77778888', 'adminnpsnkembar'),
            ['registration_code' => 'kode-uji-kuat']
        ))->assertRedirect(route('register'))->assertSessionHasErrors('npsn');

        $this->assertDatabaseMissing('users', ['username' => 'adminnpsnkembar']);
    }

    public function test_empty_registration_code_closes_registration_page_and_endpoint(): void
    {
        Config::set('auth.admin_registration_code', '');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('admin-registration-tab-template');
        $this->get(route('register'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Pendaftaran sekolah belum dibuka.');
        $this->post(route('register.store'), $this->registrationPayload('99990000', 'admintertutup'))
            ->assertForbidden();
        $this->assertDatabaseMissing('sekolahs', ['npsn' => '99990000']);
    }

    public function test_new_school_admin_can_log_in_and_school_account_lists_stay_isolated(): void
    {
        Config::set('auth.admin_registration_code', 'kode-uji-kuat');
        app(TenantContext::class)->setSekolahId(null);
        $oldSchool = Sekolah::query()->create(['nama_sekolah' => 'Sekolah Lama', 'npsn' => '12344321', 'aktif' => true]);
        $oldAdmin = User::factory()->create([
            'name' => 'Admin Sekolah Lama',
            'username' => 'admin-sekolah-lama',
            'peran' => 'admin',
            'sekolah_id' => $oldSchool->id,
        ]);
        $oldStudentUser = User::factory()->create([
            'name' => 'Siswa Sekolah Lama',
            'username' => 'siswa-sekolah-lama',
            'peran' => 'siswa',
            'sekolah_id' => $oldSchool->id,
        ]);
        Siswa::factory()->create([
            'nama' => 'Siswa Sekolah Lama',
            'user_id' => $oldStudentUser->id,
            'sekolah_id' => $oldSchool->id,
        ]);

        $this->post(route('register.store'), array_merge(
            $this->registrationPayload('22223333', 'admin-sekolah-baru'),
            ['registration_code' => 'kode-uji-kuat']
        ))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'peran' => 'admin',
            'username' => 'admin-sekolah-baru',
            'password' => 'PasswordUji123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSiswa', 0)
            ->assertSee('Belum ada data PKL di sekolah ini')
            ->assertSee('SMK Pengujian')
            ->assertSee('NPSN: 22223333')
            ->assertDontSee('SMK Negeri Teladan');
        $this->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertDontSee('admin-sekolah-lama')
            ->assertDontSee('siswa-sekolah-lama');
        $this->get(route('admin.accounts.create'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'peran' => 'admin',
            'username' => $oldAdmin->username,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertDontSee('admin-sekolah-baru');
    }

    public function test_registration_rejects_non_admin_roles(): void
    {
        Config::set('auth.admin_registration_code', 'kode-uji-kuat');

        $this->get(route('register', ['role' => 'siswa']))->assertForbidden();
        $this->post(route('register.store'), [
            'peran' => 'siswa',
            'name' => 'Siswa Uji',
            'username' => 'siswauji',
            'password' => 'PasswordUji123',
            'password_confirmation' => 'PasswordUji123',
            'registration_code' => 'kode-uji-kuat',
        ])->assertForbidden();
    }

    /** @return array<string, string> */
    private function registrationPayload(string $npsn, string $username): array
    {
        return [
            'peran' => 'admin',
            'nama_sekolah' => 'SMK Pengujian',
            'npsn' => $npsn,
            'alamat' => 'Jalan Uji Nomor 1',
            'kabupaten_kota' => 'Batam',
            'telepon' => '0778123456',
            'name' => 'Admin Uji',
            'username' => $username,
            'password' => 'PasswordUji123',
            'password_confirmation' => 'PasswordUji123',
            'registration_code' => 'kode-uji-kuat',
        ];
    }

    public function test_admin_can_create_an_account_with_its_student_profile(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        Jurusan::query()->create(['nama_jurusan' => 'PPLG', 'sekolah_id' => $admin->sekolah_id]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.accounts.index'))->assertOk();
        $this->get(route('admin.accounts.create'))->assertOk();

        $this->post(route('admin.accounts.store'), [
            'peran' => 'siswa',
            'name' => 'Siswa Uji',
            'username' => 'siswauji',
            'password' => 'PasswordUji123',
            'nis' => 'NIS-001',
            'kelas' => 'XI PPLG 1',
            'jurusan' => 'PPLG',
            'alamat' => 'Batam',
            'kontak' => '081200000001',
        ])->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('admin_account_credentials');

        $studentUser = User::query()->where('username', 'siswauji')->firstOrFail();
        $this->assertSame('siswa', $studentUser->peran);
        $this->assertTrue(Hash::check('PasswordUji123', $studentUser->password));
        $this->assertDatabaseHas('siswas', [
            'user_id' => $studentUser->id,
            'nis' => 'NIS-001',
            'nama' => 'Siswa Uji',
        ]);
        $this->assertInstanceOf(Siswa::class, $studentUser->siswa);
    }

    public function test_non_admin_cannot_access_account_management(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);

        $this->actingAs($student)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.accounts.store'), [])->assertForbidden();
    }
}

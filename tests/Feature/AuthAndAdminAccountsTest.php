<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAdminAccountsTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_first_admin_registration_requires_the_environment_code(): void
    {
        Config::set('auth.admin_registration_code', 'kode-uji-kuat');

        $this->get(route('register'))->assertOk();
        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Admin Uji',
            'username' => 'adminpertama',
            'password' => 'PasswordUji123',
            'password_confirmation' => 'PasswordUji123',
            'registration_code' => 'salah',
        ])->assertRedirect(route('register'))->assertSessionHasErrors('registration_code');

        $this->post(route('register.store'), [
            'name' => 'Admin Uji',
            'username' => 'adminpertama',
            'password' => 'PasswordUji123',
            'password_confirmation' => 'PasswordUji123',
            'registration_code' => 'kode-uji-kuat',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'username' => 'adminpertama',
            'peran' => 'admin',
            'email' => null,
        ]);
        $this->assertTrue(Hash::check('PasswordUji123', User::query()->where('username', 'adminpertama')->value('password')));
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

    public function test_admin_can_create_an_account_with_its_student_profile(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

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

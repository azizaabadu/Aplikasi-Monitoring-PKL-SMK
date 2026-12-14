<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DudiAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_link_multiple_dudi_accounts_to_one_partner(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $firstAccount = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $secondAccount = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $admin->sekolah_id])->save();

        $this->actingAs($admin)
            ->put(route('admin.users.profile.update', $firstAccount), [
                'profile_type' => 'pembimbing_dudi',
                'profile_id' => $dudi->id,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('admin.users.profile.update', $secondAccount), [
                'profile_type' => 'pembimbing_dudi',
                'profile_id' => $dudi->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('dudi_user', [
            'dudi_id' => $dudi->id,
            'user_id' => $firstAccount->id,
        ]);
        $this->assertDatabaseHas('dudi_user', [
            'dudi_id' => $dudi->id,
            'user_id' => $secondAccount->id,
        ]);
    }

    public function test_public_registration_cannot_create_a_dudi_account(): void
    {
        Config::set('auth.admin_registration_code', 'kode-uji-kuat');

        $response = $this->post(route('register.store'), [
            'peran' => 'pembimbing_dudi',
            'username' => 'dudi-barang',
            'nama' => 'Pembimbing DUDI',
            'email' => 'pembimbing@example.test',
            'password' => 'Password-12345',
            'password_confirmation' => 'Password-12345',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'pembimbing@example.test']);
    }

    public function test_social_login_routes_are_removed(): void
    {
        $this->assertFalse(Route::has('oauth.redirect'));
        $this->assertFalse(Route::has('oauth.callback'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $response = $this->post(route('register.store'), [
            'peran' => 'pembimbing_dudi',
            'username' => 'dudi-barang',
            'nama' => 'Pembimbing DUDI',
            'email' => 'pembimbing@example.test',
            'password' => 'Password-12345',
            'password_confirmation' => 'Password-12345',
        ]);

        $response->assertSessionHasErrors('peran');
        $this->assertDatabaseMissing('users', ['email' => 'pembimbing@example.test']);
    }

    public function test_social_registration_cannot_start_for_the_dudi_role(): void
    {
        $response = $this->get(route('oauth.redirect', [
            'provider' => 'google',
            'peran' => 'pembimbing_dudi',
        ]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Akun Pembimbing DUDI dibuat oleh admin. Hubungi admin sekolah untuk mendapatkan akses.');
    }
}

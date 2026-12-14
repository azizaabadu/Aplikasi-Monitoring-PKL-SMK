<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDudiAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_link_multiple_accounts_and_remove_one_from_a_partner(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $admin->sekolah_id])->save();
        $firstAccount = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $secondAccount = User::factory()->create(['peran' => 'pembimbing_dudi']);

        $this->actingAs($admin)
            ->get(route('admin.dudi-accounts'))
            ->assertOk()
            ->assertSee($dudi->nama_dudi)
            ->assertSee($firstAccount->username);

        $this->actingAs($admin)
            ->post(route('admin.dudi-accounts.attach', $dudi), ['user_id' => $firstAccount->id])
            ->assertRedirect(route('admin.dudi-accounts'));
        $this->actingAs($admin)
            ->post(route('admin.dudi-accounts.attach', $dudi), ['user_id' => $secondAccount->id])
            ->assertRedirect(route('admin.dudi-accounts'));

        $this->assertDatabaseHas('dudi_user', ['dudi_id' => $dudi->id, 'user_id' => $firstAccount->id]);
        $this->assertDatabaseHas('dudi_user', ['dudi_id' => $dudi->id, 'user_id' => $secondAccount->id]);

        $this->actingAs($admin)
            ->delete(route('admin.dudi-accounts.detach', [$dudi, $firstAccount]))
            ->assertRedirect(route('admin.dudi-accounts'));

        $this->assertDatabaseMissing('dudi_user', ['dudi_id' => $dudi->id, 'user_id' => $firstAccount->id]);
        $this->assertDatabaseHas('dudis', ['id' => $dudi->id, 'user_id' => $secondAccount->id]);
    }

    public function test_admin_cannot_assign_an_account_already_linked_to_another_partner(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $account = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $firstDudi = Dudi::factory()->create();
        $secondDudi = Dudi::factory()->create();
        $firstDudi->forceFill(['dibuat_oleh_sekolah_id' => $admin->sekolah_id])->save();
        $secondDudi->forceFill(['dibuat_oleh_sekolah_id' => $admin->sekolah_id])->save();
        $firstDudi->users()->attach($account);

        $this->actingAs($admin)
            ->from(route('admin.dudi-accounts'))
            ->post(route('admin.dudi-accounts.attach', $secondDudi), ['user_id' => $account->id])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('dudi_user', [
            'dudi_id' => $secondDudi->id,
            'user_id' => $account->id,
        ]);
    }

    public function test_non_admin_cannot_access_dudi_account_management(): void
    {
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);

        $this->actingAs($user)
            ->get(route('admin.dudi-accounts'))
            ->assertForbidden();
    }
}

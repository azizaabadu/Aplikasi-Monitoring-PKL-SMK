<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDudiFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_dudi_feedback(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $dudi = Dudi::factory()->create(['dibuat_oleh_sekolah_id' => $admin->sekolah_id]);
        $feedback = DudiFeedback::factory()->create([
            'dudi_id' => $dudi->id,
            'sekolah_id' => $admin->sekolah_id,
            'siswa_id' => null,
            'kategori' => 'Masukan untuk sekolah',
            'judul' => 'Saran pembekalan siswa',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.feedback'))
            ->assertOk()
            ->assertSee($feedback->judul)
            ->assertSee('Masukan umum sekolah');
    }

    public function test_non_admin_cannot_view_dudi_feedback(): void
    {
        $user = User::factory()->create(['peran' => 'guru']);

        $this->actingAs($user)
            ->get(route('admin.feedback'))
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\UserController;
use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Sekolah;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AccountManagementTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_use_teacher_or_major_from_another_school(): void
    {
        $schoolA = $this->school('Sekolah A', '701001');
        $schoolB = $this->school('Sekolah B', '701002');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $teacherUser = User::factory()->create(['peran' => 'guru', 'sekolah_id' => $schoolB->id]);
        $teacher = Guru::query()->create([
            'user_id' => $teacherUser->id,
            'nama' => 'Guru B',
            'sekolah_id' => $schoolB->id,
        ]);
        Jurusan::query()->create(['nama_jurusan' => 'Jurusan B', 'sekolah_id' => $schoolB->id]);

        $this->actingAs($admin)->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'peran' => 'siswa',
            'name' => 'Siswa Baru',
            'username' => 'siswa-baru-tenant',
            'password' => 'PasswordAman123',
            'nis' => 'NIS-BARU-701',
            'kelas' => 'XI',
            'jurusan' => 'Jurusan B',
            'guru_id' => $teacher->id,
        ])->assertRedirect(route('admin.accounts.create'))
            ->assertSessionHasErrors(['jurusan', 'guru_id']);

        $this->assertDatabaseMissing('users', ['username' => 'siswa-baru-tenant']);
    }

    public function test_admin_cannot_assign_dudi_to_student_account_before_placement(): void
    {
        $schoolA = $this->school('Sekolah A', '702001');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $dudi = Dudi::factory()->create();

        $this->actingAs($admin)->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'peran' => 'siswa',
            'name' => 'Siswa Baru',
            'username' => 'siswa-dengan-dudi',
            'password' => 'PasswordAman123',
            'nis' => 'NIS-BARU-702',
            'kelas' => 'XI',
            'jurusan' => 'PPLG',
            'dudi_id' => $dudi->id,
        ])->assertRedirect(route('admin.accounts.create'))
            ->assertSessionHasErrors('dudi_id');

        $this->assertDatabaseMissing('users', ['username' => 'siswa-dengan-dudi']);
    }

    public function test_admin_account_always_uses_the_current_school(): void
    {
        $schoolA = $this->school('Sekolah A', '703001');
        $schoolB = $this->school('Sekolah B', '703002');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);

        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'peran' => 'admin',
            'name' => 'Admin Tambahan',
            'username' => 'admin-tambahan-703',
            'password' => 'PasswordAman123',
            'sekolah_id' => $schoolB->id,
        ])->assertRedirect(route('admin.accounts.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'admin-tambahan-703',
            'peran' => 'admin',
            'sekolah_id' => $schoolA->id,
        ]);
    }

    public function test_admin_cannot_change_or_disable_own_account_and_last_admin_is_protected(): void
    {
        $school = $this->school('Sekolah A', '704001');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $school->id]);

        $this->actingAs($admin)->patch(route('admin.accounts.update', $admin), [
            'peran' => 'siswa',
            'name' => $admin->name,
            'username' => $admin->username,
        ])->assertRedirect()
            ->assertSessionHas('error', 'Peran akun sendiri tidak dapat diubah. Minta admin lain mengelola akun ini.');

        $this->patch(route('admin.accounts.status', $admin), ['aktif' => false])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'peran' => 'admin', 'aktif' => true]);

        $this->patchJson(route('admin.users.update', $admin), ['peran' => 'siswa'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Akun yang sedang digunakan tidak dapat dinonaktifkan atau berganti peran. Minta admin lain mengelola akun ini.');

        $secondAdmin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $school->id, 'aktif' => false]);
        $this->withoutMiddleware();
        $tenantContext = new TenantContext;
        $tenantContext->setSekolahId((int) $school->id);
        $this->app->instance(TenantContext::class, $tenantContext);
        $request = Request::create('/admin/users/'.$admin->id, 'PATCH', ['peran' => 'siswa']);
        $request->setUserResolver(fn (): User => $secondAdmin);
        $response = app(UserController::class)->update($request, $admin);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya. Aktifkan admin lain terlebih dahulu.', $response->getData(true)['message']);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'peran' => 'admin', 'aktif' => true]);
    }

    public function test_account_search_and_status_filter_are_school_scoped(): void
    {
        $schoolA = $this->school('Sekolah A', '705001');
        $schoolB = $this->school('Sekolah B', '705002');
        $adminA = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        User::factory()->create(['name' => 'Nama Target', 'username' => 'target-aktif', 'sekolah_id' => $schoolA->id, 'aktif' => true]);
        User::factory()->create(['name' => 'Nama Target Nonaktif', 'username' => 'target-nonaktif', 'sekolah_id' => $schoolA->id, 'aktif' => false]);
        User::factory()->create(['name' => 'Nama Target Sekolah B', 'username' => 'target-sekolah-b', 'sekolah_id' => $schoolB->id]);

        $this->actingAs($adminA)->get(route('admin.accounts.index', ['q' => 'target', 'status' => 'aktif']))
            ->assertOk()
            ->assertSee('target-aktif')
            ->assertDontSee('target-nonaktif')
            ->assertDontSee('target-sekolah-b');

        $this->get(route('admin.accounts.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('target-nonaktif')
            ->assertDontSee('target-aktif')
            ->assertDontSee('target-sekolah-b');
    }

    public function test_role_layouts_show_the_authenticated_users_school(): void
    {
        $schoolA = $this->school('Sekolah A', '707001');
        $schoolB = $this->school('Sekolah B', '707002');
        $layouts = [
            'admin' => 'admin',
            'guru' => 'guru',
            'siswa' => 'student',
            'orang_tua' => 'orangtua',
            'kepala_sekolah' => 'kepsek',
            'pembimbing_dudi' => 'dudi',
        ];

        foreach ($layouts as $role => $layout) {
            $user = User::factory()->create([
                'peran' => $role,
                'sekolah_id' => $role === 'pembimbing_dudi' ? null : $schoolA->id,
            ]);

            $this->actingAs($user);
            $html = View::make('layouts.'.$layout, ['errors' => new ViewErrorBag])->render();

            if ($role === 'pembimbing_dudi') {
                $this->assertStringNotContainsString('Sekolah A', $html);
            } else {
                $this->assertStringContainsString('Sekolah A', $html);
            }
            $this->assertStringNotContainsString('Sekolah B', $html);
        }

        $this->assertDatabaseHas('sekolahs', ['id' => $schoolB->id]);
    }

    public function test_dudi_account_form_only_includes_profiles_owned_by_the_school(): void
    {
        $schoolA = $this->school('Sekolah A', '706001');
        $schoolB = $this->school('Sekolah B', '706002');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $partner = Dudi::factory()->create(['nama_dudi' => 'Mitra Aktif A']);
        $otherPartner = Dudi::factory()->create(['nama_dudi' => 'Mitra B']);
        $partner->forceFill(['dibuat_oleh_sekolah_id' => $schoolA->id])->save();
        $otherPartner->forceFill(['dibuat_oleh_sekolah_id' => $schoolB->id])->save();
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolA->id,
            'dudi_id' => $partner->id,
            'status' => 'aktif',
            'tanggal' => today(),
            'dibuat_oleh' => $schoolA->id,
        ]);
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $otherPartner->id,
            'status' => 'aktif',
            'tanggal' => today(),
            'dibuat_oleh' => $schoolB->id,
        ]);

        $this->actingAs($admin)->get(route('admin.accounts.create'))
            ->assertOk()
            ->assertSee('Mitra Aktif A')
            ->assertDontSee('Mitra B');

        $this->post(route('admin.accounts.store'), [
            'peran' => 'pembimbing_dudi',
            'name' => 'Pembimbing Mitra A',
            'username' => 'pembimbing-mitra-a',
            'password' => 'PasswordAman123',
            'dudi_id' => $partner->id,
        ])->assertRedirect(route('admin.accounts.index'));
        $this->assertDatabaseHas('users', ['username' => 'pembimbing-mitra-a', 'sekolah_id' => null]);
        $this->assertDatabaseHas('dudi_user', ['dudi_id' => $partner->id, 'user_id' => User::query()->where('username', 'pembimbing-mitra-a')->value('id')]);
        $this->get(route('admin.accounts.index'))->assertSee('pembimbing-mitra-a');

        $this->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'peran' => 'pembimbing_dudi',
            'name' => 'Pembimbing Mitra B',
            'username' => 'pembimbing-mitra-b',
            'password' => 'PasswordAman123',
            'dudi_id' => $otherPartner->id,
        ])->assertRedirect(route('admin.accounts.create'))
            ->assertSessionHasErrors('dudi_id');
        $this->assertDatabaseMissing('users', ['username' => 'pembimbing-mitra-b']);
    }

    private function school(string $name, string $npsn): Sekolah
    {
        return Sekolah::query()->create(['nama_sekolah' => $name, 'npsn' => $npsn, 'aktif' => true]);
    }
}

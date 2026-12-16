<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveTenant;
use App\Models\Jurnal;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantRouteAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->setSekolahId(null);
    }

    public function test_every_authenticated_route_uses_tenant_resolution(): void
    {
        $protectedRoutes = collect(Route::getRoutes())->filter(function ($route): bool {
            $middleware = $route->gatherMiddleware();

            return in_array('auth', $middleware, true) || collect($middleware)->contains(fn (string $name): bool => str_starts_with($name, 'role:'));
        });

        $this->assertNotEmpty($protectedRoutes);

        foreach ($protectedRoutes as $route) {
            $this->assertContains(
                ResolveTenant::class,
                $route->gatherMiddleware(),
                'Route '.$route->uri().' must resolve a tenant before continuing.'
            );
        }
    }

    public function test_logbook_photo_route_denies_a_different_school_and_private_storage_routes_require_signatures(): void
    {
        Storage::fake('local');

        $schoolA = $this->school('Sekolah A', '991001');
        $schoolB = $this->school('Sekolah B', '991002');
        $studentAUser = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolA->id]);
        $studentBUser = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolB->id]);
        $studentA = Siswa::factory()->create(['user_id' => $studentAUser->id, 'sekolah_id' => $schoolA->id]);
        $studentB = Siswa::factory()->create(['user_id' => $studentBUser->id, 'sekolah_id' => $schoolB->id]);
        $journalB = Jurnal::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Dokumentasi aktivitas lintas sekolah.',
            'foto' => 'sekolah_'.$schoolB->id.'/logbook/foto.jpg',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        Storage::disk('local')->put($journalB->foto, 'isi foto uji');

        $this->actingAs($studentAUser)
            ->get(route('siswa.logbook.foto', $journalB))
            ->assertNotFound();

        $this->actingAs($studentBUser)
            ->get(route('siswa.logbook.foto', $journalB))
            ->assertOk();

        $this->get('/storage/sekolah_'.$schoolB->id.'/logbook/foto.jpg')->assertForbidden();
        $this->put('/storage/sekolah_'.$schoolB->id.'/logbook/foto.jpg', ['payload' => 'data'])->assertForbidden();
    }

    public function test_legacy_logbook_photo_command_moves_files_to_school_private_storage(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $school = $this->school('Sekolah Arsip', '991003');
        $user = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $school->id]);
        $student = Siswa::factory()->create(['user_id' => $user->id, 'sekolah_id' => $school->id]);
        $journal = Jurnal::query()->create([
            'sekolah_id' => $school->id,
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Foto logbook lama untuk dipindahkan.',
            'foto' => 'logbook/foto-lama.jpg',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        Storage::disk('public')->put($journal->foto, 'isi foto lama');

        $this->artisan('app:secure-legacy-logbook-photos')->assertSuccessful();

        $this->assertSame('sekolah_'.$school->id.'/logbook/foto-lama.jpg', $journal->fresh()->foto);
        Storage::disk('local')->assertExists($journal->fresh()->foto);
        Storage::disk('public')->assertMissing('logbook/foto-lama.jpg');
    }

    public function test_unbacked_sample_pages_render_an_empty_state_without_sample_accounts_or_totals(): void
    {
        $school = $this->school('Sekolah Tampilan', '991004');
        $admin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $school->id]);
        $student = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $school->id]);

        foreach ([
            'admin.monitoring-pembimbing' => 'Belum ada data guru pembimbing.',
            'admin.rekapitulasi-nilai' => 'Belum ada penempatan disetujui pada periode ini.',
        ] as $routeName => $emptyState) {
            $this->actingAs($admin)->get(route($routeName))
                ->assertOk()
                ->assertDontSee('Dra. Sri Wahyuni, M.Pd')
                ->assertDontSee('382')
                ->assertSee($emptyState);
        }

        $this->actingAs($admin)->get(route('admin.pengaturan-akun'))
            ->assertRedirect(route('admin.accounts.index'));

        $this->actingAs($student)->get(route('siswa.laporan'))
            ->assertOk()
            ->assertDontSee('Rizky Pratama')
            ->assertDontSee('Laporan_PKL_RizkyPratama')
            ->assertSee('Laporan Akhir & Rekapitulasi PKL');
    }

    private function school(string $name, string $npsn): Sekolah
    {
        return Sekolah::query()->create([
            'nama_sekolah' => $name,
            'npsn' => $npsn,
            'aktif' => true,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AccountImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_student_import_creates_account_profile_and_one_time_credentials(): void
    {
        [$school, $admin] = $this->schoolAndAdmin();
        Jurusan::query()->create(['sekolah_id' => $school->id, 'nama_jurusan' => 'PPLG', 'aktif' => true]);
        $file = $this->csv('nis;nama;kelas;jurusan;nip_guru;asal_sekolah;alamat;kontak'."\n".'NIS-900;Ayu;XI PPLG 1;PPLG;;;;');

        $this->actingAs($admin)->post(route('admin.accounts.import.preview'), ['peran' => 'siswa', 'file' => $file])->assertRedirect(route('admin.accounts.import'));
        $preview = session('admin_account_import_preview');
        $this->assertSame([], $preview['errors']);
        $this->assertDatabaseMissing('siswas', ['nis' => 'NIS-900']);

        $this->post(route('admin.accounts.import.store'), ['token' => $preview['token']])->assertRedirect(route('admin.accounts.import'));
        $account = User::query()->where('peran', 'siswa')->where('sekolah_id', $school->id)->firstOrFail();
        $this->assertDatabaseHas('siswas', ['nis' => 'NIS-900', 'sekolah_id' => $school->id, 'user_id' => $account->id]);
        $this->assertNotSame('NIS-900', $account->password);
        $this->assertStringStartsWith('$2y$', $account->password);
        $this->assertTrue(session()->has('admin_account_import_credentials'));
        $download = $this->get(route('admin.accounts.import.credentials'))->assertOk()->assertStreamed();
        $this->assertStringContainsString('nama;peran;username;password', $download->streamedContent());
        $this->assertFalse(session()->has('admin_account_import_credentials'));
        $this->get(route('admin.accounts.import.credentials'))->assertRedirect(route('admin.accounts.import'));
    }

    public function test_invalid_row_blocks_entire_import_and_shows_specific_error(): void
    {
        [$school, $admin] = $this->schoolAndAdmin();
        Jurusan::query()->create(['sekolah_id' => $school->id, 'nama_jurusan' => 'PPLG', 'aktif' => true]);
        $file = $this->csv("nis;nama;kelas;jurusan\nNIS-901;Ayu;XI;PPLG\n;Bela;XI;PPLG");

        $this->actingAs($admin)->post(route('admin.accounts.import.preview'), ['peran' => 'siswa', 'file' => $file])->assertRedirect(route('admin.accounts.import'));
        $this->get(route('admin.accounts.import'))->assertOk()->assertSee('Kolom wajib diisi.')->assertSee('Tidak ada data yang disimpan.');
        $this->assertDatabaseMissing('users', ['name' => 'Ayu']);
        $this->assertDatabaseMissing('siswas', ['nis' => 'NIS-901']);
    }

    public function test_student_import_rejects_foreign_school_major_and_teacher(): void
    {
        [$schoolA, $admin] = $this->schoolAndAdmin();
        $schoolB = Sekolah::query()->create(['nama_sekolah' => 'Sekolah B', 'npsn' => '20000002', 'aktif' => true]);
        app(TenantContext::class)->setSekolahId($schoolB->id);
        $foreignMajor = Jurusan::query()->create(['sekolah_id' => $schoolB->id, 'nama_jurusan' => 'TJKT', 'aktif' => true]);
        $foreignTeacherUser = User::factory()->create(['name' => 'Guru B', 'username' => 'guru-b', 'peran' => 'guru', 'sekolah_id' => $schoolB->id]);
        $foreignTeacher = Guru::query()->create(['user_id' => $foreignTeacherUser->id, 'sekolah_id' => $schoolB->id, 'nip' => 'NIP-B', 'nama' => 'Guru B']);
        app(TenantContext::class)->setSekolahId($schoolA->id);
        $file = $this->csv("nis;nama;kelas;jurusan;nip_guru\nNIS-902;Ayu;XI;TJKT;NIP-B");

        $this->actingAs($admin)->post(route('admin.accounts.import.preview'), ['peran' => 'siswa', 'file' => $file])->assertRedirect(route('admin.accounts.import'));
        $this->get(route('admin.accounts.import'))->assertOk()->assertSee('Jurusan tidak ditemukan')->assertSee('Guru pembimbing tidak ditemukan');
        $this->assertDatabaseMissing('siswas', ['nis' => 'NIS-902']);
        $this->assertNotNull($foreignMajor->id);
        $this->assertNotNull($foreignTeacher->id);
    }

    public function test_parent_import_rejects_student_nis_from_another_school(): void
    {
        [$schoolA, $admin] = $this->schoolAndAdmin();
        $schoolB = Sekolah::query()->create(['nama_sekolah' => 'Sekolah B', 'npsn' => '20000003', 'aktif' => true]);
        app(TenantContext::class)->setSekolahId($schoolB->id);
        $studentUser = User::factory()->create(['name' => 'Siswa B', 'username' => 'siswa-b', 'peran' => 'siswa', 'sekolah_id' => $schoolB->id]);
        Siswa::query()->create(['user_id' => $studentUser->id, 'sekolah_id' => $schoolB->id, 'nis' => 'NIS-B', 'nama' => 'Siswa B', 'kelas' => 'XI', 'jurusan' => 'PPLG']);
        app(TenantContext::class)->setSekolahId($schoolA->id);
        $file = $this->csv("nis_siswa;nama;nama_ayah;nama_ibu;nama_wali;kontak;alamat\nNIS-B;Wali B;;;;;");

        $this->actingAs($admin)->post(route('admin.accounts.import.preview'), ['peran' => 'orang_tua', 'file' => $file])->assertRedirect(route('admin.accounts.import'));
        $this->get(route('admin.accounts.import'))->assertOk()->assertSee('NIS siswa tidak ditemukan di sekolah ini.');
        $this->assertDatabaseMissing('users', ['name' => 'Wali B']);
    }

    public function test_existing_dudi_is_rejected_with_mitra_menu_guidance(): void
    {
        [$school, $admin] = $this->schoolAndAdmin();
        $existing = Dudi::query()->create(['nama_dudi' => 'PT Mitra Sudah Ada', 'alamat' => 'Batam']);
        $file = $this->csv("nama_dudi;nomor_identitas_usaha;alamat;pimpinan;bidang_usaha;kontak;jurusan;kuota\nCV Mitra Sudah Ada;;Batam;;;;;10");

        $this->actingAs($admin)->post(route('admin.accounts.import.preview'), ['peran' => 'pembimbing_dudi', 'file' => $file])->assertRedirect(route('admin.accounts.import'));
        $this->get(route('admin.accounts.import'))->assertOk()->assertSee('menu Mitra DUDI untuk menjalin kemitraan.');
        $this->assertSame(1, Dudi::query()->where('nama_dudi', 'PT Mitra Sudah Ada')->count());
        $this->assertDatabaseMissing('users', ['peran' => 'pembimbing_dudi', 'name' => 'CV Mitra Sudah Ada']);

        $existing->forceFill(['nomor_identitas_usaha' => 'ID-EXISTING'])->save();
        $otherName = $this->csv("nama_dudi;nomor_identitas_usaha;alamat;pimpinan;bidang_usaha;kontak;jurusan;kuota\nPT Nama Berbeda;ID-EXISTING;Batam;;;;;10");
        $this->post(route('admin.accounts.import.preview'), ['peran' => 'pembimbing_dudi', 'file' => $otherName])->assertRedirect(route('admin.accounts.import'));
        $this->get(route('admin.accounts.import'))->assertOk()->assertSee('DUDI dengan nomor identitas usaha ini sudah terdaftar.');
    }

    public function test_new_dudi_import_creates_shared_profile_account_and_active_school_partnership(): void
    {
        [$school, $admin] = $this->schoolAndAdmin();
        $file = $this->csv("nama_dudi;nomor_identitas_usaha;alamat;pimpinan;bidang_usaha;kontak;jurusan;kuota\nPT Usaha Baru;ID-NEW-01;Batam;Budi;Teknologi;0812;PPLG;5");

        $this->actingAs($admin)->post(route('admin.accounts.import.preview'), ['peran' => 'pembimbing_dudi', 'file' => $file])->assertRedirect(route('admin.accounts.import'));
        $preview = session('admin_account_import_preview');
        $this->post(route('admin.accounts.import.store'), ['token' => $preview['token']])->assertRedirect(route('admin.accounts.import'));

        $dudi = Dudi::query()->where('nama_dudi', 'PT Usaha Baru')->firstOrFail();
        $this->assertDatabaseHas('dudi_sekolah', ['sekolah_id' => $school->id, 'dudi_id' => $dudi->id, 'status' => 'aktif', 'dibuat_oleh' => $school->id]);
        $this->assertSame('usaha baru', $dudi->nama_normalisasi);
        $this->assertDatabaseHas('users', ['id' => $dudi->user_id, 'peran' => 'pembimbing_dudi', 'sekolah_id' => null]);
    }

    public function test_import_templates_support_csv_and_xlsx_and_reject_manual_only_roles(): void
    {
        [, $admin] = $this->schoolAndAdmin();

        $this->actingAs($admin)->get(route('admin.accounts.import.template', ['siswa', 'csv']))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get(route('admin.accounts.import.template', ['siswa', 'xlsx']))->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get(route('admin.accounts.import.template', ['admin', 'csv']))->assertNotFound();
        $this->post(route('admin.accounts.import.preview'), ['peran' => 'admin', 'file' => $this->csv("nama\nAdmin")])->assertSessionHasErrors('peran');
    }

    private function schoolAndAdmin(): array
    {
        $school = Sekolah::query()->create(['nama_sekolah' => 'Sekolah Impor', 'npsn' => '20000001', 'aktif' => true]);
        app(TenantContext::class)->setSekolahId($school->id);
        $admin = User::factory()->create(['name' => 'Admin Impor', 'username' => 'admin-import', 'peran' => 'admin', 'sekolah_id' => $school->id]);

        return [$school, $admin];
    }

    private function csv(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('akun.csv', $contents);
    }
}

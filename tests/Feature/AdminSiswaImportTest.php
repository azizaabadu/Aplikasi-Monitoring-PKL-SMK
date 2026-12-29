<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminSiswaImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_excel_template(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.impor-siswa.template'))
            ->assertOk()
            ->assertDownload('template-impor-siswa.xlsx');
    }

    public function test_admin_import_saves_origin_school_for_each_student(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $file = UploadedFile::fake()->createWithContent(
            'siswa.csv',
            "nis;nama;kelas;jurusan;asal_sekolah\n123456;Ayu;XI RPL;RPL;SMK Negeri Satu\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.impor-siswa.store'), ['file_siswa' => $file])
            ->assertRedirect(route('admin.manajemen-siswa'));

        $this->assertDatabaseHas('siswas', [
            'nis' => '123456',
            'asal_sekolah' => 'SMK Negeri Satu',
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MultiTenantFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_schema_requires_school_keys_and_keeps_dudi_users_nullable(): void
    {
        $schoolTables = [
            'users',
            'jurusan',
            'periode_pkl',
            'gurus',
            'siswas',
            'orang_tuas',
            'pilihan_mitras',
            'penempatans',
            'absensis',
            'jurnals',
            'penilaians',
            'rubrik_penilaians',
            'kunjungan_monitorings',
            'pemberitahuan',
            'sertifikat_dudi',
            'dudi_kuotas',
            'dudi_feedback',
            'dudi_partnership_requests',
            'dudi_cancellation_requests',
        ];

        $this->assertTrue(Schema::hasTable('sekolahs'));
        $this->assertTrue(Schema::hasTable('dudi_sekolah'));
        $this->assertFalse(Schema::hasColumn('dudis', 'sekolah_id'));

        foreach ($schoolTables as $tableName) {
            $this->assertTrue(Schema::hasColumn($tableName, 'sekolah_id'), $tableName);
            $column = collect(DB::select("PRAGMA table_info('{$tableName}')"))
                ->firstWhere('name', 'sekolah_id');

            $this->assertSame($tableName === 'users' ? 0 : 1, $column->notnull, $tableName);
            $foreignKeys = DB::select("PRAGMA foreign_key_list('{$tableName}')");

            $this->assertTrue(collect($foreignKeys)->contains(
                fn (object $foreignKey): bool => $foreignKey->table === 'sekolahs',
            ), $tableName);

            $indexes = DB::select("PRAGMA index_list('{$tableName}')");

            $this->assertTrue(collect($indexes)->contains(
                fn (object $index): bool => str_contains($index->name, 'sekolah_id'),
            ), $tableName);
        }

        $this->assertTrue(Schema::hasColumn('dudis', 'dibuat_oleh_sekolah_id'));
        $this->assertTrue(Schema::hasColumn('dudis', 'nomor_identitas_usaha'));
        $this->assertTrue(Schema::hasColumn('dudis', 'nama_normalisasi'));
        $this->assertTrue(Schema::hasTable('mitra_dudis'));
        $dudiIndexes = DB::select("PRAGMA index_list('dudis')");

        $this->assertTrue(collect($dudiIndexes)->contains(
            fn (object $index): bool => $index->name === 'dudis_nomor_identitas_usaha_unique' && $index->unique === 1,
        ));
        $this->assertTrue(collect($dudiIndexes)->contains(
            fn (object $index): bool => $index->name === 'dudis_nama_normalisasi_index',
        ));
    }

    public function test_backfill_assigns_legacy_rows_and_keeps_duplicate_dudi_candidates_separate(): void
    {
        $student = Siswa::factory()->create();
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $period = PeriodePkl::factory()->create();
        $firstDudi = Dudi::factory()->create(['nama_dudi' => 'PT Solusi Teknologi Nusantara']);
        $matchingNameDudi = Dudi::factory()->create(['nama_dudi' => 'P.T. Solusi Teknologi Nusantara']);
        $otherDudi = Dudi::factory()->create(['nama_dudi' => 'PT Mitra Lain']);

        $placement = Penempatan::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $firstDudi->id,
        ]);
        Penempatan::query()->create([
            'siswa_id' => Siswa::factory()->create()->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $firstDudi->id,
        ]);
        Penempatan::query()->create([
            'siswa_id' => Siswa::factory()->create()->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $otherDudi->id,
        ]);

        $backfill = require database_path('migrations/2026_12_07_065347_backfill_legacy_school_ownership.php');
        $backfill->up();

        $schoolId = DB::table('sekolahs')->where('npsn', '10403982')->value('id');

        $this->assertDatabaseHas('sekolahs', [
            'id' => $schoolId,
            'nama_sekolah' => 'SMK Negeri 1 Batam',
            'npsn' => '10403982',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $student->user_id,
            'sekolah_id' => $schoolId,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $dudiUser->id,
            'sekolah_id' => null,
        ]);
        $this->assertDatabaseHas('siswas', [
            'id' => $student->id,
            'sekolah_id' => $schoolId,
        ]);
        $this->assertDatabaseHas('penempatans', [
            'id' => $placement->id,
            'sekolah_id' => $schoolId,
        ]);
        $this->assertDatabaseHas('dudi_kuotas', [
            'sekolah_id' => $schoolId,
            'dudi_id' => $firstDudi->id,
            'periode_pkl_id' => $period->id,
            'kuota' => $firstDudi->kuota,
        ]);
        $this->assertDatabaseHas('dudi_sekolah', [
            'sekolah_id' => $schoolId,
            'dudi_id' => $firstDudi->id,
            'status' => 'aktif',
            'dibuat_oleh' => $schoolId,
        ]);
        $this->assertDatabaseHas('dudi_sekolah', [
            'sekolah_id' => $schoolId,
            'dudi_id' => $otherDudi->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseCount('dudi_sekolah', 2);
        $this->assertDatabaseHas('dudis', [
            'id' => $firstDudi->id,
            'nama_normalisasi' => 'solusi teknologi nusantara',
            'dibuat_oleh_sekolah_id' => $schoolId,
        ]);
        $this->assertDatabaseHas('dudis', [
            'id' => $matchingNameDudi->id,
            'nama_normalisasi' => 'solusi teknologi nusantara',
        ]);
        $this->assertDatabaseCount('dudis', 3);
    }

    public function test_dudi_school_pair_cannot_be_inserted_twice(): void
    {
        $schoolId = DB::table('sekolahs')->where('npsn', '10403982')->value('id');
        $dudi = Dudi::factory()->create();

        DB::table('dudi_sekolah')->insert([
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => now()->toDateString(),
            'dibuat_oleh' => $schoolId,
        ]);

        $this->expectException(QueryException::class);

        DB::table('dudi_sekolah')->insert([
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => now()->toDateString(),
            'dibuat_oleh' => $schoolId,
        ]);
    }

    public function test_database_seeder_assigns_school_to_legacy_school_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $schoolId = DB::table('sekolahs')->where('npsn', '10403982')->value('id');

        $this->assertDatabaseHas('users', [
            'username' => 'admin1',
            'sekolah_id' => $schoolId,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'dudi1',
            'sekolah_id' => null,
        ]);
        $this->assertDatabaseHas('siswas', [
            'nis' => '2026002',
            'sekolah_id' => $schoolId,
            'dudi_id' => null,
        ]);
        $this->assertDatabaseHas('dudi_sekolah', [
            'sekolah_id' => $schoolId,
            'status' => 'aktif',
        ]);
    }
}

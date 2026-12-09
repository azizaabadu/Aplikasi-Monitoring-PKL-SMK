<?php

namespace Tests\Feature;

use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchoolDatabaseConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_owned_columns_are_required_except_for_dudi_users(): void
    {
        $tables = [
            'dudi_sekolah', 'jurusan', 'periode_pkl', 'gurus', 'siswas', 'orang_tuas', 'pilihan_mitras',
            'penempatans', 'absensis', 'jurnals', 'penilaians', 'rubrik_penilaians',
            'kunjungan_monitorings', 'pemberitahuan', 'sertifikat_dudi', 'dudi_kuotas',
            'dudi_feedback', 'dudi_partnership_requests', 'dudi_cancellation_requests',
        ];

        foreach ($tables as $table) {
            $schoolColumn = collect(Schema::getColumns($table))->firstWhere('name', 'sekolah_id');

            $this->assertNotNull($schoolColumn, "{$table}.sekolah_id harus tersedia.");
            $this->assertFalse($schoolColumn['nullable'], "{$table}.sekolah_id harus NOT NULL.");
        }

        $userSchoolColumn = collect(Schema::getColumns('users'))->firstWhere('name', 'sekolah_id');
        $this->assertTrue($userSchoolColumn['nullable']);

        $dudiUser = User::factory()->create([
            'peran' => 'pembimbing_dudi',
            'sekolah_id' => null,
        ]);

        $this->assertDatabaseHas('users', ['id' => $dudiUser->id, 'sekolah_id' => null]);
        $this->assertDatabaseRejects(function (): void {
            DB::table('users')->insert([
                'name' => 'Akun tanpa sekolah',
                'username' => 'akun-tanpa-sekolah',
                'email' => null,
                'password' => 'hashed-password',
                'peran' => 'admin',
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function test_school_scoped_unique_values_can_repeat_between_schools_only(): void
    {
        $schoolA = $this->createSchool('Sekolah A', '10000001');
        $schoolB = $this->createSchool('Sekolah B', '10000002');
        $this->createSchoolUsersAndProfiles($schoolA, 'a');
        $this->createSchoolUsersAndProfiles($schoolB, 'b');

        $this->assertDatabaseCount('jurusan', 2);
        $this->assertDatabaseCount('siswas', 2);
        $this->assertDatabaseCount('gurus', 2);
        $this->assertSame(2, DB::table('rubrik_penilaians')->where('nilai_min', 50)->count());
        $this->assertDatabaseCount('users', 4);
        $this->assertSame(2, DB::table('users')->where('email', 'sama@example.test')->count());

        $this->assertDatabaseRejects(fn () => DB::table('jurusan')->insert($this->majorRow($schoolA, 'PPLG')));
        $this->assertDatabaseRejects(fn () => DB::table('siswas')->insert($this->studentRow($schoolA, 'NIS-1', 'a')));
        $this->assertDatabaseRejects(fn () => DB::table('gurus')->insert($this->teacherRow($schoolA, 'NIP-1', 'a')));
        $this->assertDatabaseRejects(fn () => DB::table('rubrik_penilaians')->insert($this->rubricRow($schoolA, 'a')));

        $this->createUser($schoolA, 'akun-email-null-a', null);
        $this->createUser($schoolA, 'akun-email-null-b', null);
        DB::table('gurus')->insert($this->teacherRow($schoolA, null, 'null-a'));
        DB::table('gurus')->insert($this->teacherRow($schoolA, null, 'null-b'));
        $this->assertDatabaseRejects(fn () => $this->createUser($schoolA, 'siswa-email-duplicate', 'sama@example.test'));
    }

    private function createSchool(string $name, string $npsn): Sekolah
    {
        return Sekolah::query()->create(['nama_sekolah' => $name, 'npsn' => $npsn]);
    }

    private function createSchoolUsersAndProfiles(Sekolah $school, string $suffix): void
    {
        $studentUser = $this->createUser($school, "siswa-{$suffix}", 'sama@example.test');
        $teacherUser = $this->createUser($school, "guru-{$suffix}");

        DB::table('jurusan')->insert($this->majorRow($school, 'PPLG'));
        DB::table('siswas')->insert($this->studentRow($school, 'NIS-1', $suffix, $studentUser->id));
        DB::table('gurus')->insert($this->teacherRow($school, 'NIP-1', $suffix, $teacherUser->id));
        DB::table('rubrik_penilaians')->insert($this->rubricRow($school, $suffix));
    }

    private function createUser(Sekolah $school, string $username, ?string $email = null): User
    {
        return User::factory()->create([
            'name' => $username,
            'username' => $username,
            'email' => $email ?? "{$username}@example.test",
            'peran' => 'siswa',
            'sekolah_id' => $school->id,
        ]);
    }

    /** @return array<string, mixed> */
    private function majorRow(Sekolah $school, string $name): array
    {
        return ['sekolah_id' => $school->id, 'nama_jurusan' => $name, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()];
    }

    /** @return array<string, mixed> */
    private function studentRow(Sekolah $school, string $nis, string $suffix, ?int $userId = null): array
    {
        return [
            'user_id' => $userId ?? $this->createUser($school, "siswa-duplicate-{$suffix}")->id,
            'sekolah_id' => $school->id,
            'nis' => $nis,
            'nama' => "Siswa {$suffix}",
            'kelas' => 'XI',
            'jurusan' => 'PPLG',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /** @return array<string, mixed> */
    private function teacherRow(Sekolah $school, ?string $nip, string $suffix, ?int $userId = null): array
    {
        return [
            'user_id' => $userId ?? $this->createUser($school, "guru-duplicate-{$suffix}")->id,
            'sekolah_id' => $school->id,
            'nip' => $nip,
            'nama' => "Guru {$suffix}",
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /** @return array<string, mixed> */
    private function rubricRow(Sekolah $school, string $suffix): array
    {
        return [
            'sekolah_id' => $school->id,
            'komponen' => 'nilai_teknis',
            'nilai_min' => 50,
            'nilai_max' => 59,
            'deskripsi' => "Rubrik {$suffix}",
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function assertDatabaseRejects(\Closure $write): void
    {
        try {
            $write();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Database seharusnya menolak data yang melanggar constraint.');
    }
}

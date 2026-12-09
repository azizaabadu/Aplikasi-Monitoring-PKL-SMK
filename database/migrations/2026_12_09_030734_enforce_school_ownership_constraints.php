<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->ensureSchoolOwnershipDataIsReady();
        $this->ensureCompositeUniqueValuesAreReady();

        foreach ($this->schoolOwnedTables() as $tableName) {
            if ($tableName === 'users') {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['sekolah_id']);
                $table->unsignedBigInteger('sekolah_id')->nullable(false)->change();
                $table->foreign('sekolah_id')->references('id')->on('sekolahs')->restrictOnDelete();
            });
        }

        $this->replacePerSchoolUniqueIndexes();
        $this->addUserSchoolRequirement();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->removeUserSchoolRequirement();
        $this->restorePerSchoolUniqueIndexes();

        foreach (array_reverse($this->schoolOwnedTables()) as $tableName) {
            if ($tableName === 'users') {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['sekolah_id']);
                $table->unsignedBigInteger('sekolah_id')->nullable()->change();
                $table->foreign('sekolah_id')->references('id')->on('sekolahs')->nullOnDelete();
            });
        }
    }

    private function ensureSchoolOwnershipDataIsReady(): void
    {
        foreach ($this->schoolOwnedTables() as $tableName) {
            $query = DB::table($tableName)->whereNull('sekolah_id');

            if ($tableName === 'users') {
                $query->where('peran', '<>', 'pembimbing_dudi');
            }

            if ($query->exists()) {
                throw new RuntimeException("Migrasi dihentikan: {$tableName} memiliki baris yang wajib memiliki sekolah_id. Periksa dan petakan data tersebut sebelum menjalankan migrasi kembali.");
            }
        }
    }

    private function ensureCompositeUniqueValuesAreReady(): void
    {
        foreach ($this->compositeUniqueColumns() as $tableName => $columns) {
            $query = DB::table($tableName)
                ->whereNotNull('sekolah_id')
                ->select(array_merge(['sekolah_id'], $columns))
                ->groupBy(array_merge(['sekolah_id'], $columns))
                ->havingRaw('COUNT(*) > 1');

            foreach ($columns as $column) {
                $query->whereNotNull($column);
            }

            if ($query->exists()) {
                throw new RuntimeException("Migrasi dihentikan: {$tableName} memiliki nilai duplikat untuk unique komposit per sekolah. Tinjau data duplikat sebelum menjalankan migrasi kembali.");
            }
        }
    }

    private function replacePerSchoolUniqueIndexes(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email']);
            $table->unique(['sekolah_id', 'email'], 'users_sekolah_email_unique');
        });

        Schema::table('gurus', function (Blueprint $table): void {
            $table->dropUnique(['nip']);
            $table->unique(['sekolah_id', 'nip'], 'gurus_sekolah_nip_unique');
        });

        Schema::table('siswas', function (Blueprint $table): void {
            $table->dropUnique(['nis']);
            $table->unique(['sekolah_id', 'nis'], 'siswas_sekolah_nis_unique');
        });

        Schema::table('jurusan', function (Blueprint $table): void {
            $table->dropUnique(['nama_jurusan']);
            $table->unique(['sekolah_id', 'nama_jurusan'], 'jurusan_sekolah_nama_unique');
        });

        Schema::table('rubrik_penilaians', function (Blueprint $table): void {
            $table->dropUnique(['komponen', 'nilai_min']);
            $table->unique(['sekolah_id', 'komponen', 'nilai_min'], 'rubrik_sekolah_komponen_nilai_min_unique');
        });
    }

    private function restorePerSchoolUniqueIndexes(): void
    {
        Schema::table('rubrik_penilaians', function (Blueprint $table): void {
            $table->dropUnique('rubrik_sekolah_komponen_nilai_min_unique');
            $table->unique(['komponen', 'nilai_min']);
        });

        Schema::table('jurusan', function (Blueprint $table): void {
            $table->dropUnique('jurusan_sekolah_nama_unique');
            $table->unique('nama_jurusan');
        });

        Schema::table('siswas', function (Blueprint $table): void {
            $table->dropUnique('siswas_sekolah_nis_unique');
            $table->unique('nis');
        });

        Schema::table('gurus', function (Blueprint $table): void {
            $table->dropUnique('gurus_sekolah_nip_unique');
            $table->unique('nip');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_sekolah_email_unique');
            $table->unique('email');
        });
    }

    private function addUserSchoolRequirement(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER users_school_required_on_insert BEFORE INSERT ON users WHEN NEW.peran <> 'pembimbing_dudi' AND NEW.sekolah_id IS NULL BEGIN SELECT RAISE(ABORT, 'school role requires sekolah_id'); END");
            DB::unprepared("CREATE TRIGGER users_school_required_on_update BEFORE UPDATE OF peran, sekolah_id ON users WHEN NEW.peran <> 'pembimbing_dudi' AND NEW.sekolah_id IS NULL BEGIN SELECT RAISE(ABORT, 'school role requires sekolah_id'); END");

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_school_required_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_school_required_update');
        DB::unprepared("CREATE TRIGGER trg_users_school_required_insert BEFORE INSERT ON users FOR EACH ROW BEGIN IF NEW.peran <> 'pembimbing_dudi' AND NEW.sekolah_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sekolah_id wajib diisi untuk peran selain pembimbing_dudi'; END IF; END");
        DB::unprepared("CREATE TRIGGER trg_users_school_required_update BEFORE UPDATE ON users FOR EACH ROW BEGIN IF NEW.peran <> 'pembimbing_dudi' AND NEW.sekolah_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sekolah_id wajib diisi untuk peran selain pembimbing_dudi'; END IF; END");
    }

    private function removeUserSchoolRequirement(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS users_school_required_on_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS users_school_required_on_update');

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_school_required_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_school_required_update');
    }

    /**
     * @return array<string, list<string>>
     */
    private function compositeUniqueColumns(): array
    {
        return [
            'users' => ['email'],
            'gurus' => ['nip'],
            'siswas' => ['nis'],
            'jurusan' => ['nama_jurusan'],
            'rubrik_penilaians' => ['komponen', 'nilai_min'],
        ];
    }

    /**
     * @return list<string>
     */
    private function schoolOwnedTables(): array
    {
        return [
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
    }
};

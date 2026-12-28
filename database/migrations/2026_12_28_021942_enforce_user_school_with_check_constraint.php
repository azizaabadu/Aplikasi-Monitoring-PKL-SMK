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
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $version = (string) DB::selectOne('SELECT VERSION() AS version')->version;
        $isMariaDb = str_contains($version, 'MariaDB');
        $pattern = $isMariaDb ? '/(\d+\.\d+\.\d+)-MariaDB/' : '/^(\d+\.\d+\.\d+)/';

        if (! preg_match($pattern, $version, $matches)
            || version_compare($matches[1], $isMariaDb ? '10.2.1' : '8.0.16', '<')) {
            throw new RuntimeException('Database harus mendukung CHECK yang diterapkan (MySQL 8.0.16+ atau MariaDB 10.2.1+).');
        }

        $invalidUsers = DB::table('users')->whereNull('sekolah_id')
            ->where(function ($query): void {
                $query->whereNull('peran')->orWhere('peran', '<>', 'pembimbing_dudi');
            })->exists();

        if ($invalidUsers) {
            throw new RuntimeException('Migrasi dihentikan: pengguna selain pembimbing DUDI wajib memiliki sekolah_id.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['sekolah_id']);
            $table->foreign('sekolah_id')->references('id')->on('sekolahs');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_school_required_check CHECK (sekolah_id IS NOT NULL OR (peran IS NOT NULL AND peran = 'pembimbing_dudi'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $version = (string) DB::selectOne('SELECT VERSION() AS version')->version;
        $drop = str_contains($version, 'MariaDB') ? 'DROP CONSTRAINT' : 'DROP CHECK';
        DB::statement("ALTER TABLE users {$drop} users_school_required_check");

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['sekolah_id']);
            $table->foreign('sekolah_id')->references('id')->on('sekolahs')->nullOnDelete();
        });
    }
};

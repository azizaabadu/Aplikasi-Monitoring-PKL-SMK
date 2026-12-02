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
        Schema::table('dudi_feedback', function (Blueprint $table): void {
            $table->dropForeign(['siswa_id']);
            $table->unsignedBigInteger('siswa_id')->nullable()->change();
            $table->foreign('siswa_id')->references('id')->on('siswas')->cascadeOnDelete();
            $table->foreignId('penempatan_id')->nullable()->after('dudi_id')->constrained()->nullOnDelete();
            $table->foreignId('ditulis_oleh')->nullable()->after('penempatan_id')->constrained('users')->nullOnDelete();
            $table->string('tingkat', 10)->nullable()->after('kategori');
            $table->text('catatan_tindak_lanjut')->nullable()->after('deskripsi');
            $table->foreignId('ditindaklanjuti_oleh')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('baru')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('dudi_feedback')->whereNull('siswa_id')->exists()) {
            throw new RuntimeException('Umpan balik tanpa siswa harus dipindahkan atau dihapus sebelum migrasi ini dapat dibatalkan.');
        }

        Schema::table('dudi_feedback', function (Blueprint $table): void {
            $table->dropForeign(['penempatan_id']);
            $table->dropForeign(['ditulis_oleh']);
            $table->dropForeign(['ditindaklanjuti_oleh']);
            $table->dropForeign(['siswa_id']);
            $table->dropColumn(['penempatan_id', 'ditulis_oleh', 'tingkat', 'catatan_tindak_lanjut', 'ditindaklanjuti_oleh']);
            $table->unsignedBigInteger('siswa_id')->nullable(false)->change();
            $table->foreign('siswa_id')->references('id')->on('siswas')->cascadeOnDelete();
            $table->string('status', 20)->default('baru')->change();
        });
    }
};

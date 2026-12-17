<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('penempatans', function (Blueprint $table): void {
            $table->timestamp('nilai_terkunci_at')->nullable();
            $table->foreignId('nilai_terkunci_oleh')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('periode_pkl', function (Blueprint $table): void {
            $table->timestamp('nilai_dirilis_at')->nullable();
            $table->foreignId('nilai_dirilis_oleh')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('bobot_nilai_periode', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolahs')->cascadeOnDelete();
            $table->foreignId('periode_pkl_id')->constrained('periode_pkl')->cascadeOnDelete();
            $table->string('jurusan', 100);
            $table->unsignedTinyInteger('bobot_dudi_teknis')->default(50);
            $table->unsignedTinyInteger('bobot_dudi_sikap')->default(30);
            $table->unsignedTinyInteger('bobot_guru_laporan')->default(20);
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['sekolah_id', 'periode_pkl_id', 'jurusan']);
        });

        Schema::create('audit_nilai_pkl', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolahs')->cascadeOnDelete();
            $table->foreignId('periode_pkl_id')->constrained('periode_pkl')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 40);
            $table->text('alasan')->nullable();
            $table->json('perubahan')->nullable();
            $table->timestamps();
            $table->index(['sekolah_id', 'periode_pkl_id', 'siswa_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_nilai_pkl');
        Schema::dropIfExists('bobot_nilai_periode');

        Schema::table('periode_pkl', function (Blueprint $table): void {
            $table->dropForeign(['nilai_dirilis_oleh']);
            $table->dropColumn(['nilai_dirilis_at', 'nilai_dirilis_oleh']);
        });

        Schema::table('penempatans', function (Blueprint $table): void {
            $table->dropForeign(['nilai_terkunci_oleh']);
            $table->dropColumn(['nilai_terkunci_at', 'nilai_terkunci_oleh']);
        });
    }
};

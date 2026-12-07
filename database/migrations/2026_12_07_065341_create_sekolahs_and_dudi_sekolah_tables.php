<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sekolahs', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_sekolah');
            $table->string('npsn', 8)->unique();
            $table->text('alamat')->nullable();
            $table->string('kabupaten_kota')->nullable();
            $table->string('telepon')->nullable();
            $table->string('email')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('dudi_sekolah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolahs')->cascadeOnDelete();
            $table->foreignId('dudi_id')->constrained('dudis')->cascadeOnDelete();
            $table->string('status', 20)->default('menunggu');
            $table->date('tanggal');
            $table->foreignId('dibuat_oleh')->constrained('sekolahs')->restrictOnDelete();
            $table->string('nomor_mou')->nullable();
            $table->string('status_mou')->nullable();
            $table->timestamps();

            $table->unique(['sekolah_id', 'dudi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dudi_sekolah');
        Schema::dropIfExists('sekolahs');
    }
};

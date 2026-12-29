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
        Schema::create('absensi_peringatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('penempatan_id')->constrained('penempatans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 40);
            $table->string('tingkat', 20);
            $table->string('judul');
            $table->text('pesan');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'siswa_id', 'tanggal', 'jenis'], 'absensi_peringatan_penerima_harian_unique');
            $table->index(['user_id', 'read_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_peringatans');
    }
};

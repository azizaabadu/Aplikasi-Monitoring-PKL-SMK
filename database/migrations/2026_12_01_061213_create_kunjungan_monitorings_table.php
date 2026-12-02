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
        Schema::create('kunjungan_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('dudi_id')->nullable()->constrained('dudis')->nullOnDelete();
            $table->date('tanggal');
            $table->text('kondisi_siswa');
            $table->text('kondisi_tempat');
            $table->text('tindak_lanjut');
            $table->boolean('internal')->default(false);
            $table->index(['guru_id', 'tanggal']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kunjungan_monitorings');
    }
};

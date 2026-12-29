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
        Schema::create('penempatan_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penempatan_id')->constrained('penempatans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('aksi', 40);
            $table->foreignId('dudi_sebelum_id')->nullable()->constrained('dudis')->nullOnDelete();
            $table->foreignId('dudi_sesudah_id')->nullable()->constrained('dudis')->nullOnDelete();
            $table->string('status_sebelum', 40)->nullable();
            $table->string('status_sesudah', 40)->nullable();
            $table->text('alasan')->nullable();
            $table->timestamps();

            $table->index(['penempatan_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penempatan_histories');
    }
};

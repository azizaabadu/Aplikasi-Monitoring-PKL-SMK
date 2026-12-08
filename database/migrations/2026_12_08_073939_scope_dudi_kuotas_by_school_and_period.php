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
        Schema::table('dudi_kuotas', function (Blueprint $table): void {
            $table->dropUnique('dudi_kuotas_dudi_id_periode_pkl_id_unique');
            $table->unique(['sekolah_id', 'dudi_id', 'periode_pkl_id'], 'dudi_kuotas_sekolah_dudi_periode_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dudi_kuotas', function (Blueprint $table): void {
            $table->dropUnique('dudi_kuotas_sekolah_dudi_periode_unique');
            $table->unique(['dudi_id', 'periode_pkl_id'], 'dudi_kuotas_dudi_id_periode_pkl_id_unique');
        });
    }
};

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
        Schema::table('penempatans', function (Blueprint $table): void {
            $table->index('siswa_id');
        });

        Schema::table('penempatans', function (Blueprint $table): void {
            $table->dropUnique(['siswa_id', 'periode_pkl_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $duplicatePlacement = DB::table('penempatans')
            ->select('siswa_id', 'periode_pkl_id')
            ->groupBy('siswa_id', 'periode_pkl_id')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicatePlacement !== null) {
            throw new RuntimeException('Penempatan berulang sudah tercatat; batalkan atau arsipkan data tersebut sebelum memulihkan batas unik.');
        }

        Schema::table('penempatans', function (Blueprint $table): void {
            $table->unique(['siswa_id', 'periode_pkl_id']);
            $table->dropIndex(['siswa_id']);
        });
    }
};

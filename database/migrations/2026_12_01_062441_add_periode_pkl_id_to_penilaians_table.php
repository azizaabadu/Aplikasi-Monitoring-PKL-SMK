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
        Schema::table('penilaians', function (Blueprint $table): void {
            $table->foreignId('periode_pkl_id')
                ->nullable()
                ->after('siswa_id')
                ->constrained('periode_pkl')
                ->nullOnDelete();
            $table->index(['periode_pkl_id', 'penilai']);
        });

        DB::table('penilaians')
            ->whereNull('periode_pkl_id')
            ->orderBy('id')
            ->chunkById(100, function ($assessments): void {
                foreach ($assessments as $assessment) {
                    $periodIds = DB::table('penempatans')
                        ->where('siswa_id', $assessment->siswa_id)
                        ->where('status', 'disetujui')
                        ->pluck('periode_pkl_id')
                        ->unique();

                    if ($periodIds->count() === 1) {
                        DB::table('penilaians')
                            ->where('id', $assessment->id)
                            ->update(['periode_pkl_id' => $periodIds->first()]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penilaians', function (Blueprint $table): void {
            $table->dropForeign(['periode_pkl_id']);
            $table->dropIndex(['periode_pkl_id', 'penilai']);
            $table->dropColumn('periode_pkl_id');
        });
    }
};

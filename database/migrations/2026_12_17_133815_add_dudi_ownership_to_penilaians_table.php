<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penilaians', function (Blueprint $table): void {
            $table->foreignId('dudi_id')
                ->nullable()
                ->after('periode_pkl_id')
                ->constrained('dudis')
                ->nullOnDelete();
            $table->index(['dudi_id', 'periode_pkl_id']);
        });

        DB::table('penilaians')
            ->where('penilai', 'Industri')
            ->whereNull('dudi_id')
            ->orderBy('id')
            ->chunkById(100, function ($assessments): void {
                foreach ($assessments as $assessment) {
                    $placement = DB::table('penempatans')
                        ->where('siswa_id', $assessment->siswa_id)
                        ->where('status', 'disetujui')
                        ->when($assessment->periode_pkl_id !== null, fn ($query) => $query
                            ->where('periode_pkl_id', $assessment->periode_pkl_id))
                        ->orderByDesc('id')
                        ->first(['dudi_id']);

                    if ($placement?->dudi_id !== null) {
                        DB::table('penilaians')
                            ->where('id', $assessment->id)
                            ->update(['dudi_id' => $placement->dudi_id]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('penilaians', function (Blueprint $table): void {
            $table->dropForeign(['dudi_id']);
            $table->dropIndex(['dudi_id', 'periode_pkl_id']);
            $table->dropColumn('dudi_id');
        });
    }
};

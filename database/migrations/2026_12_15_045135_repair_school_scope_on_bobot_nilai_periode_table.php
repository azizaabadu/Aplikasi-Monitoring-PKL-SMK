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
        if (! Schema::hasTable('bobot_nilai_periode') || Schema::hasColumn('bobot_nilai_periode', 'sekolah_id')) {
            return;
        }

        $orphanedWeights = DB::table('bobot_nilai_periode')
            ->leftJoin('periode_pkl', 'periode_pkl.id', '=', 'bobot_nilai_periode.periode_pkl_id')
            ->whereNull('periode_pkl.sekolah_id')
            ->orWhereNull('periode_pkl.id')
            ->exists();

        if ($orphanedWeights) {
            throw new RuntimeException('Migrasi bobot nilai dihentikan karena ada bobot periode yang tidak memiliki sekolah. Petakan data periode tersebut terlebih dahulu.');
        }

        $duplicateWeights = DB::table('bobot_nilai_periode')
            ->select('bobot_nilai_periode.periode_pkl_id', 'bobot_nilai_periode.jurusan')
            ->groupBy('bobot_nilai_periode.periode_pkl_id', 'bobot_nilai_periode.jurusan')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateWeights) {
            throw new RuntimeException('Migrasi bobot nilai dihentikan karena ada bobot jurusan duplikat dalam satu periode. Rapikan data duplikat terlebih dahulu.');
        }

        Schema::table('bobot_nilai_periode', function (Blueprint $table): void {
            $table->unsignedBigInteger('sekolah_id')->nullable()->after('id');
        });

        DB::table('bobot_nilai_periode')
            ->join('periode_pkl', 'periode_pkl.id', '=', 'bobot_nilai_periode.periode_pkl_id')
            ->whereNull('bobot_nilai_periode.sekolah_id')
            ->update(['bobot_nilai_periode.sekolah_id' => DB::raw('periode_pkl.sekolah_id')]);

        Schema::table('bobot_nilai_periode', function (Blueprint $table): void {
            $table->unsignedBigInteger('sekolah_id')->nullable(false)->change();
            $table->foreign('sekolah_id', 'bobot_nilai_periode_sekolah_foreign')
                ->references('id')
                ->on('sekolahs')
                ->cascadeOnDelete();
            $table->unique(
                ['sekolah_id', 'periode_pkl_id', 'jurusan'],
                'bobot_nilai_periode_school_period_jurusan_unique',
            );
        });
    }

    /**
     * Keep the repaired school ownership column when rolling back this compatibility migration.
     */
    public function down(): void {}
};

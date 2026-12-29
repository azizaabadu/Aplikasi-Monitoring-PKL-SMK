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
        if (! Schema::hasTable('audit_nilai_pkl') || Schema::hasColumn('audit_nilai_pkl', 'sekolah_id')) {
            return;
        }

        $invalidAuditRecords = DB::table('audit_nilai_pkl')
            ->leftJoin('periode_pkl', 'periode_pkl.id', '=', 'audit_nilai_pkl.periode_pkl_id')
            ->leftJoin('siswas', 'siswas.id', '=', 'audit_nilai_pkl.siswa_id')
            ->whereNull('periode_pkl.sekolah_id')
            ->orWhereNull('siswas.id')
            ->orWhereColumn('periode_pkl.sekolah_id', '<>', 'siswas.sekolah_id')
            ->exists();

        if ($invalidAuditRecords) {
            throw new RuntimeException('Migrasi audit nilai dihentikan karena sekolah pada periode dan siswa tidak cocok. Periksa data audit terlebih dahulu.');
        }

        Schema::table('audit_nilai_pkl', function (Blueprint $table): void {
            $table->unsignedBigInteger('sekolah_id')->nullable()->after('id');
        });

        DB::table('audit_nilai_pkl')
            ->join('periode_pkl', 'periode_pkl.id', '=', 'audit_nilai_pkl.periode_pkl_id')
            ->whereNull('audit_nilai_pkl.sekolah_id')
            ->update(['audit_nilai_pkl.sekolah_id' => DB::raw('periode_pkl.sekolah_id')]);

        Schema::table('audit_nilai_pkl', function (Blueprint $table): void {
            $table->unsignedBigInteger('sekolah_id')->nullable(false)->change();
            $table->foreign('sekolah_id', 'audit_nilai_pkl_sekolah_foreign')
                ->references('id')
                ->on('sekolahs')
                ->cascadeOnDelete();
            $table->index(['sekolah_id', 'periode_pkl_id', 'siswa_id'], 'audit_nilai_pkl_school_period_student_index');
        });
    }

    /**
     * Keep audit school ownership when rolling back this compatibility migration.
     */
    public function down(): void {}
};

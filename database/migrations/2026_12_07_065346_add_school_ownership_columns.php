<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->schoolOwnedTables() as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('sekolah_id')->nullable()->index()->constrained('sekolahs')->nullOnDelete();
            });
        }

        Schema::table('dudis', function (Blueprint $table): void {
            $table->foreignId('dibuat_oleh_sekolah_id')->nullable()->index()->constrained('sekolahs')->nullOnDelete();
            $table->string('nomor_identitas_usaha')->nullable()->unique();
            $table->string('nama_normalisasi')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('dudis', function (Blueprint $table): void {
            $table->dropUnique(['nomor_identitas_usaha']);
            $table->dropIndex(['nama_normalisasi']);
            $table->dropIndex(['dibuat_oleh_sekolah_id']);
            $table->dropConstrainedForeignId('dibuat_oleh_sekolah_id');
            $table->dropColumn(['nomor_identitas_usaha', 'nama_normalisasi']);
        });

        foreach (array_reverse($this->schoolOwnedTables()) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex(['sekolah_id']);
                $table->dropConstrainedForeignId('sekolah_id');
            });
        }
    }

    /**
     * @return list<string>
     */
    private function schoolOwnedTables(): array
    {
        return [
            'users',
            'jurusan',
            'periode_pkl',
            'gurus',
            'siswas',
            'orang_tuas',
            'pilihan_mitras',
            'penempatans',
            'absensis',
            'jurnals',
            'penilaians',
            'rubrik_penilaians',
            'kunjungan_monitorings',
            'pemberitahuan',
            'sertifikat_dudi',
            'dudi_kuotas',
            'dudi_feedback',
            'dudi_partnership_requests',
            'dudi_cancellation_requests',
        ];
    }
};

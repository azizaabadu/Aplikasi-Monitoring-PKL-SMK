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
            $table->timestamp('dudi_dikonfirmasi_pada')->nullable()->after('disetujui_pada');
            $table->text('catatan_penolakan')->nullable()->after('dudi_dikonfirmasi_pada');
        });

        DB::table('penempatans')
            ->where('status', 'menunggu_persetujuan')
            ->update(['status' => 'menunggu_dudi']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('penempatans')
            ->where('status', 'menunggu_dudi')
            ->update(['status' => 'menunggu_persetujuan']);

        Schema::table('penempatans', function (Blueprint $table): void {
            $table->dropColumn(['dudi_dikonfirmasi_pada', 'catatan_penolakan']);
        });
    }
};

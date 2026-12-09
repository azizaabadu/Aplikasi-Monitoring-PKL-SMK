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
        Schema::table('penempatans', function (Blueprint $table) {
            $table->time('jam_masuk')->nullable()->after('hari_kerja');
            $table->time('jam_pulang')->nullable()->after('jam_masuk');
            $table->text('catatan_kerja')->nullable()->after('jam_pulang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penempatans', function (Blueprint $table) {
            $table->dropColumn(['jam_masuk', 'jam_pulang', 'catatan_kerja']);
        });
    }
};

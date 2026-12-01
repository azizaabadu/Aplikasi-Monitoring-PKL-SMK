<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penempatans', function (Blueprint $table) {
            $table->json('hari_kerja')->nullable()->after('dudi_id');
        });
    }

    public function down(): void
    {
        Schema::table('penempatans', function (Blueprint $table) {
            $table->dropColumn('hari_kerja');
        });
    }
};

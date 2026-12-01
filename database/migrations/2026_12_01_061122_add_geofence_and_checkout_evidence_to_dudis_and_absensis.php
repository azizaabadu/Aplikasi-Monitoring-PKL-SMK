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
        Schema::table('dudis', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('radius_presensi')->default(7);
        });

        Schema::table('absensis', function (Blueprint $table): void {
            $table->string('foto_pulang')->nullable();
            $table->decimal('latitude_masuk', 10, 7)->nullable();
            $table->decimal('longitude_masuk', 10, 7)->nullable();
            $table->decimal('latitude_pulang', 10, 7)->nullable();
            $table->decimal('longitude_pulang', 10, 7)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table): void {
            $table->dropColumn([
                'foto_pulang',
                'latitude_masuk',
                'longitude_masuk',
                'latitude_pulang',
                'longitude_pulang',
            ]);
        });

        Schema::table('dudis', function (Blueprint $table): void {
            $table->dropColumn(['latitude', 'longitude', 'radius_presensi']);
        });
    }
};

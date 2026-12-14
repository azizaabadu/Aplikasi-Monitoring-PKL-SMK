<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom latitude dan longitude pada tabel DUDI (sesuaikan nama tabel jika berbeda).
     */
    public function up(): void
    {
        $tableName = Schema::hasTable('dudis') ? 'dudis' : (Schema::hasTable('dudi') ? 'dudi' : 'users');

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            if (! Schema::hasColumn($tableName, 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable();
            }
            if (! Schema::hasColumn($tableName, 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable();
            }
        });
    }

    public function down(): void
    {
        $tableName = Schema::hasTable('dudis') ? 'dudis' : (Schema::hasTable('dudi') ? 'dudi' : 'users');

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            $cols = array_filter(['latitude', 'longitude'], fn ($col) => Schema::hasColumn($tableName, $col));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

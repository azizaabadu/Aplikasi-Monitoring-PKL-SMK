<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode_pkl', function (Blueprint $table): void {
            $table->boolean('nilai_dirilis')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('periode_pkl', function (Blueprint $table): void {
            $table->dropColumn('nilai_dirilis');
        });
    }
};

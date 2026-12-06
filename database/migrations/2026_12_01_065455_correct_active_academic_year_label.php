<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('periode_pkl')
            ->where('status', 'berjalan')
            ->where('tahun_ajaran', '2024/2025 Genap')
            ->whereDate('tanggal_mulai', '>=', '2026-01-01')
            ->whereDate('tanggal_mulai', '<', '2027-01-01')
            ->whereDate('tanggal_selesai', '>=', '2027-01-01')
            ->update(['tahun_ajaran' => '2026/2027']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('periode_pkl')
            ->where('status', 'berjalan')
            ->where('tahun_ajaran', '2026/2027')
            ->whereDate('tanggal_mulai', '>=', '2026-01-01')
            ->whereDate('tanggal_mulai', '<', '2027-01-01')
            ->whereDate('tanggal_selesai', '>=', '2027-01-01')
            ->update(['tahun_ajaran' => '2024/2025 Genap']);
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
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
        Schema::create('dudi_menu_dibaca', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('menu', 30);
            $table->unsignedBigInteger('item_id');
            $table->timestamp('dibaca_pada');
            $table->unique(['user_id', 'menu', 'item_id']);
        });

        $attendanceReads = DB::table('dudi_user')
            ->join('penempatans', function (JoinClause $join): void {
                $join->on('penempatans.dudi_id', '=', 'dudi_user.dudi_id')
                    ->where('penempatans.status', 'disetujui');
            })
            ->join('absensis', 'absensis.siswa_id', '=', 'penempatans.siswa_id')
            ->select('dudi_user.user_id')
            ->selectRaw('? as menu', ['kehadiran'])
            ->addSelect('absensis.id as item_id')
            ->selectRaw('? as dibaca_pada', [now()])
            ->distinct();

        DB::table('dudi_menu_dibaca')->insertUsing(
            ['user_id', 'menu', 'item_id', 'dibaca_pada'],
            $attendanceReads
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dudi_menu_dibaca');
    }
};

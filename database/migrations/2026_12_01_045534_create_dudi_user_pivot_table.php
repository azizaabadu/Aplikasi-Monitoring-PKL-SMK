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
        Schema::create('dudi_user', function (Blueprint $table): void {
            $table->foreignId('dudi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['dudi_id', 'user_id']);
            $table->unique('user_id');
        });

        DB::table('dudis')
            ->whereNotNull('user_id')
            ->orderBy('id')
            ->chunkById(100, function ($dudis): void {
                DB::table('dudi_user')->insertOrIgnore(
                    $dudis->map(fn (object $dudi): array => [
                        'dudi_id' => $dudi->id,
                        'user_id' => $dudi->user_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->all()
                );
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dudi_user');
    }
};

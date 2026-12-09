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
        $this->ensureForeignKeyIndexes();

        Schema::table('dudi_kuotas', function (Blueprint $table): void {
            $table->dropUnique('dudi_kuotas_dudi_id_periode_pkl_id_unique');
        });

        Schema::table('dudi_kuotas', function (Blueprint $table): void {
            $table->unique(['sekolah_id', 'dudi_id', 'periode_pkl_id'], 'dudi_kuotas_sekolah_dudi_periode_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->ensureForeignKeyIndexes();

        Schema::table('dudi_kuotas', function (Blueprint $table): void {
            $table->unique(['dudi_id', 'periode_pkl_id'], 'dudi_kuotas_dudi_id_periode_pkl_id_unique');
        });

        Schema::table('dudi_kuotas', function (Blueprint $table): void {
            $table->dropUnique('dudi_kuotas_sekolah_dudi_periode_unique');
        });
    }

    private function ensureForeignKeyIndexes(): void
    {
        $this->ensureLeadingIndex('dudi_id', 'dudi_kuotas_dudi_id_index', ['dudi_kuotas_dudi_id_periode_pkl_id_unique'], true);
        $this->ensureLeadingIndex('periode_pkl_id', 'dudi_kuotas_periode_pkl_id_index');
        $this->ensureLeadingIndex('sekolah_id', 'dudi_kuotas_sekolah_id_index', ['dudi_kuotas_sekolah_dudi_periode_unique']);
    }

    /** @param list<string> $excludedIndexes */
    private function ensureLeadingIndex(string $column, string $indexName, array $excludedIndexes = [], bool $requireNonUnique = false): void
    {
        $hasIndex = collect(Schema::getIndexes('dudi_kuotas'))->contains(function (array $index) use ($column, $excludedIndexes, $requireNonUnique): bool {
            return ($index['columns'][0] ?? null) === $column
                && ! in_array($index['name'], $excludedIndexes, true)
                && (! $requireNonUnique || ! ($index['unique'] ?? false));
        });

        if (! $hasIndex) {
            Schema::table('dudi_kuotas', function (Blueprint $table) use ($column, $indexName): void {
                $table->index($column, $indexName);
            });
        }
    }
};

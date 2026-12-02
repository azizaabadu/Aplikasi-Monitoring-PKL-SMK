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
        Schema::create('rubrik_penilaians', function (Blueprint $table) {
            $table->id();
            $table->string('komponen', 32);
            $table->unsignedTinyInteger('nilai_min');
            $table->unsignedTinyInteger('nilai_max');
            $table->text('deskripsi');
            $table->timestamps();

            $table->unique(['komponen', 'nilai_min']);
        });

        $defaultRubrics = [
            'nilai_teknis' => [
                [0, 59, 'Belum menguasai tugas inti dan masih memerlukan pendampingan intensif.'],
                [60, 74, 'Mampu mengerjakan tugas dasar dengan arahan yang masih rutin.'],
                [75, 89, 'Mampu menyelesaikan tugas dengan baik dan hanya memerlukan sedikit arahan.'],
                [90, 100, 'Menguasai tugas secara mandiri, akurat, dan konsisten.'],
            ],
            'nilai_non_teknis' => [
                [0, 59, 'Disiplin, komunikasi, dan tanggung jawab masih memerlukan pembinaan intensif.'],
                [60, 74, 'Menunjukkan sikap kerja yang cukup, tetapi belum konsisten.'],
                [75, 89, 'Menunjukkan disiplin, komunikasi, dan tanggung jawab yang baik.'],
                [90, 100, 'Menunjukkan sikap profesional, proaktif, dan konsisten menjadi teladan.'],
            ],
        ];
        $now = now();
        $rubrics = [];

        foreach ($defaultRubrics as $component => $ranges) {
            foreach ($ranges as [$minimum, $maximum, $description]) {
                $rubrics[] = [
                    'komponen' => $component,
                    'nilai_min' => $minimum,
                    'nilai_max' => $maximum,
                    'deskripsi' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('rubrik_penilaians')->insert($rubrics);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rubrik_penilaians');
    }
};

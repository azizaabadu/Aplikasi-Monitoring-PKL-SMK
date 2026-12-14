<?php

namespace App\Support;

use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PenilaianFinalCalculator
{
    /** @var array<string, array{technical: int, behavior: int, report: int}> */
    private array $weightCache = [];

    /**
     * @param  Collection<int, Penilaian>  $penilaians
     */
    public function calculate(Siswa $siswa, PeriodePkl $periodePkl, Collection $penilaians): ?float
    {
        $dudiAssessment = $penilaians->firstWhere('penilai', 'Industri');
        $teacherAssessment = $penilaians->firstWhere('penilai', 'Guru');

        if ($dudiAssessment === null || $teacherAssessment === null) {
            $availableScores = $penilaians
                ->flatMap(fn (Penilaian $assessment): array => [
                    $assessment->nilai_teknis,
                    $assessment->nilai_non_teknis,
                ])
                ->filter(fn ($score): bool => $score !== null);

            return $availableScores->isEmpty()
                ? null
                : round((float) $availableScores->avg(), 2);
        }

        $weightKey = $siswa->sekolah_id.'|'.$periodePkl->id.'|'.$siswa->jurusan;

        if (! array_key_exists($weightKey, $this->weightCache)) {
            $weights = DB::table('bobot_nilai_periode')
                ->where('sekolah_id', $siswa->sekolah_id)
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('jurusan', $siswa->jurusan)
                ->first();
            $this->weightCache[$weightKey] = [
                'technical' => (int) ($weights->bobot_dudi_teknis ?? 50),
                'behavior' => (int) ($weights->bobot_dudi_sikap ?? 30),
                'report' => (int) ($weights->bobot_guru_laporan ?? 20),
            ];
        }

        $technicalWeight = $this->weightCache[$weightKey]['technical'];
        $workplaceBehaviorWeight = $this->weightCache[$weightKey]['behavior'];
        $reportWeight = $this->weightCache[$weightKey]['report'];

        return round(
            ((float) $dudiAssessment->nilai_teknis * $technicalWeight
                + (float) $dudiAssessment->nilai_non_teknis * $workplaceBehaviorWeight
                + (float) $teacherAssessment->nilai_teknis * $reportWeight) / 100,
            2,
        );
    }
}

<?php

namespace App\Support;

use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PenilaianFinalCalculator
{
    /** @var array<string, array{technical: int, behavior: int, report: int}|null> */
    private array $weightCache = [];

    /**
     * @param  Collection<int, Penilaian>  $penilaians
     */
    public function calculate(Siswa $siswa, PeriodePkl $periodePkl, Collection $penilaians, ?int $dudiId = null): ?float
    {
        $industryAssessments = $penilaians->where('penilai', 'Industri');
        $dudiAssessment = $dudiId !== null
            ? ($industryAssessments->firstWhere('dudi_id', $dudiId) ?? $industryAssessments->firstWhere('dudi_id', null))
            : $industryAssessments->first();
        $teacherAssessment = $penilaians->firstWhere('penilai', 'Guru');

        if ($dudiAssessment === null || $teacherAssessment === null) {
            return null;
        }

        if ($dudiAssessment->nilai_teknis === null
            || $dudiAssessment->nilai_non_teknis === null
            || $teacherAssessment->nilai_teknis === null) {
            return null;
        }

        $weightKey = $siswa->sekolah_id.'|'.$periodePkl->id.'|'.$siswa->jurusan;

        if (! array_key_exists($weightKey, $this->weightCache)) {
            $weights = DB::table('bobot_nilai_periode')
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('jurusan', $siswa->jurusan)
                ->first();
            $this->weightCache[$weightKey] = $weights === null
                ? null
                : [
                    'technical' => (int) $weights->bobot_dudi_teknis,
                    'behavior' => (int) $weights->bobot_dudi_sikap,
                    'report' => (int) $weights->bobot_guru_laporan,
                ];
        }

        $weights = $this->weightCache[$weightKey];

        if ($weights === null || array_sum($weights) !== 100) {
            return null;
        }

        return round(
            ((float) $dudiAssessment->nilai_teknis * $weights['technical']
                + (float) $dudiAssessment->nilai_non_teknis * $weights['behavior']
                + (float) $teacherAssessment->nilai_teknis * $weights['report']) / 100,
            2,
        );
    }
}

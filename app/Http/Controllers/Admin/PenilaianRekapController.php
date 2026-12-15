<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\RubrikPenilaian;
use App\Support\PenilaianFinalCalculator;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenilaianRekapController extends Controller
{
    public function index(Request $request, PenilaianFinalCalculator $calculator): View
    {
        $periodes = PeriodePkl::query()->orderByDesc('tanggal_mulai')->get();
        $periodePkl = $periodes->firstWhere('id', (int) $request->query('periode_id'))
            ?? $periodes->firstWhere('status', 'penilaian')
            ?? $periodes->firstWhere('status', 'berjalan')
            ?? $periodes->first();
        $jurusanList = Jurusan::query()->orderBy('nama_jurusan')->pluck('nama_jurusan');
        $komponenRubrik = RubrikPenilaian::COMPONENTS;
        $rubrikPenilaian = RubrikPenilaian::query()
            ->orderBy('nilai_min')
            ->get()
            ->groupBy('komponen');
        $weights = $periodePkl
            ? DB::table('bobot_nilai_periode')->where('periode_pkl_id', $periodePkl->id)->get()->keyBy('jurusan')
            : collect();
        $penempatans = $periodePkl
            ? Penempatan::query()
                ->where('periode_pkl_id', $periodePkl->id)
                ->where('status', 'disetujui')
                ->with(['siswa.penilaians' => fn ($query) => $query->where('periode_pkl_id', $periodePkl->id), 'dudi'])
                ->orderBy('dudi_id')
                ->get()
            : collect();
        $rows = $penempatans->map(function (Penempatan $penempatan) use ($calculator, $periodePkl): array {
            $dudiAssessment = $penempatan->siswa->penilaians->firstWhere('penilai', 'Industri');
            $teacherAssessment = $penempatan->siswa->penilaians->firstWhere('penilai', 'Guru');
            $complete = $dudiAssessment !== null && $teacherAssessment !== null;

            return [
                'penempatan' => $penempatan,
                'dudiAssessment' => $dudiAssessment,
                'teacherAssessment' => $teacherAssessment,
                'complete' => $complete,
                'finalScore' => $complete && $periodePkl ? $calculator->calculate($penempatan->siswa, $periodePkl, $penempatan->siswa->penilaians) : null,
            ];
        });
        $missingCount = $rows->where('complete', false)->count();
        $unlockedCount = $penempatans->whereNull('nilai_terkunci_at')->count();
        $auditHistory = $periodePkl
            ? DB::table('audit_nilai_pkl')
                ->leftJoin('siswas', 'siswas.id', '=', 'audit_nilai_pkl.siswa_id')
                ->leftJoin('users', 'users.id', '=', 'audit_nilai_pkl.user_id')
                ->where('audit_nilai_pkl.periode_pkl_id', $periodePkl->id)
                ->orderByDesc('audit_nilai_pkl.created_at')
                ->limit(30)
                ->get([
                    'audit_nilai_pkl.aksi', 'audit_nilai_pkl.alasan', 'audit_nilai_pkl.perubahan',
                    'audit_nilai_pkl.created_at', 'siswas.nama as nama_siswa', 'users.name as nama_user',
                ])
            : collect();

        return view('admin.rekapitulasi-nilai', compact(
            'periodes', 'periodePkl', 'jurusanList', 'weights', 'rows', 'missingCount', 'unlockedCount', 'auditHistory',
            'komponenRubrik', 'rubrikPenilaian'
        ));
    }

    public function saveWeights(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periode_pkl_id' => ['required', 'integer', Rule::exists('periode_pkl', 'id')->where('sekolah_id', app(TenantContext::class)->sekolahId())],
            'jurusan' => ['required', 'string', 'max:100', Rule::exists('jurusan', 'nama_jurusan')->where('sekolah_id', app(TenantContext::class)->sekolahId())],
            'bobot_dudi_teknis' => ['required', 'integer', 'between:0,100'],
            'bobot_dudi_sikap' => ['required', 'integer', 'between:0,100'],
            'bobot_guru_laporan' => ['required', 'integer', 'between:0,100'],
        ]);
        $total = $data['bobot_dudi_teknis'] + $data['bobot_dudi_sikap'] + $data['bobot_guru_laporan'];

        if ($total !== 100) {
            throw ValidationException::withMessages(['bobot_dudi_teknis' => 'Total bobot komponen harus tepat 100%.']);
        }

        $periodePkl = PeriodePkl::query()->findOrFail($data['periode_pkl_id']);
        DB::transaction(function () use ($data, $periodePkl, $request): void {
            $period = PeriodePkl::query()->lockForUpdate()->findOrFail($periodePkl->id);
            abort_if($period->nilai_dirilis_at !== null, 409, 'Bobot tidak dapat diubah setelah nilai dirilis.');

            $uniqueBy = ['periode_pkl_id' => $period->id, 'jurusan' => $data['jurusan']];
            $values = [
                'bobot_dudi_teknis' => $data['bobot_dudi_teknis'],
                'bobot_dudi_sikap' => $data['bobot_dudi_sikap'],
                'bobot_guru_laporan' => $data['bobot_guru_laporan'],
                'diubah_oleh' => $request->user()->id,
                'updated_at' => now(),
                'created_at' => now(),
            ];

            if (Schema::hasColumn('bobot_nilai_periode', 'sekolah_id')) {
                $values['sekolah_id'] = $period->sekolah_id;
            }

            DB::table('bobot_nilai_periode')->updateOrInsert($uniqueBy, $values);
        });

        return to_route('admin.rekapitulasi-nilai', ['periode_id' => $periodePkl->id])->with('status', 'Bobot nilai berhasil disimpan.');
    }

    public function release(Request $request, PeriodePkl $periodePkl): RedirectResponse
    {
        DB::transaction(function () use ($request, $periodePkl): void {
            $period = PeriodePkl::query()->lockForUpdate()->findOrFail($periodePkl->id);
            abort_if($period->nilai_dirilis_at !== null, 409, 'Nilai periode ini sudah dirilis.');

            $placements = Penempatan::query()
                ->where('periode_pkl_id', $period->id)
                ->where('status', 'disetujui')
                ->with(['siswa.penilaians' => fn ($query) => $query->where('periode_pkl_id', $period->id)])
                ->lockForUpdate()
                ->get();

            if ($placements->isEmpty()) {
                throw ValidationException::withMessages(['release' => 'Tidak ada penempatan yang dapat dirilis pada periode ini.']);
            }
            $missing = $placements->first(fn (Penempatan $placement): bool => ! $placement->siswa->penilaians->contains('penilai', 'Industri')
                || ! $placement->siswa->penilaians->contains('penilai', 'Guru'));

            if ($missing !== null) {
                throw ValidationException::withMessages(['release' => 'Nilai DUDI dan guru harus lengkap untuk seluruh siswa sebelum dirilis.']);
            }

            if ($placements->contains(fn (Penempatan $placement): bool => $placement->nilai_terkunci_at === null)) {
                throw ValidationException::withMessages(['release' => 'Guru pembimbing harus mengunci nilai setiap siswa sebelum rilis.']);
            }

            $period->update(['nilai_dirilis_at' => now(), 'nilai_dirilis_oleh' => $request->user()->id]);

            foreach ($placements as $placement) {
                $auditRecord = [
                    'periode_pkl_id' => $period->id,
                    'siswa_id' => $placement->siswa_id,
                    'user_id' => $request->user()->id,
                    'aksi' => 'nilai_dirilis',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn('audit_nilai_pkl', 'sekolah_id')) {
                    $auditRecord['sekolah_id'] = $placement->sekolah_id;
                }

                DB::table('audit_nilai_pkl')->insert($auditRecord);
            }
        });

        return to_route('admin.rekapitulasi-nilai', ['periode_id' => $periodePkl->id])->with('status', 'Nilai periode '.$periodePkl->tahun_ajaran.' berhasil dirilis kepada siswa dan orang tua.');
    }

    public function reopen(Request $request, Penempatan $penempatan): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:1000']]);
        DB::transaction(function () use ($data, $penempatan, $request): void {
            $period = PeriodePkl::query()->lockForUpdate()->findOrFail($penempatan->periode_pkl_id);
            abort_if($period->nilai_dirilis_at !== null, 409, 'Nilai yang sudah dirilis tidak dapat dibuka kembali.');
            $lockedPlacement = Penempatan::query()->lockForUpdate()->findOrFail($penempatan->id);
            abort_if($lockedPlacement->nilai_terkunci_at === null, 409, 'Nilai siswa ini belum dikunci.');
            $lockedPlacement->update(['nilai_terkunci_at' => null, 'nilai_terkunci_oleh' => null]);
            $auditRecord = [
                'periode_pkl_id' => $lockedPlacement->periode_pkl_id,
                'siswa_id' => $lockedPlacement->siswa_id,
                'user_id' => $request->user()->id,
                'aksi' => 'nilai_dibuka_admin',
                'alasan' => $data['alasan'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('audit_nilai_pkl', 'sekolah_id')) {
                $auditRecord['sekolah_id'] = $lockedPlacement->sekolah_id;
            }

            DB::table('audit_nilai_pkl')->insert($auditRecord);
        });

        return to_route('admin.rekapitulasi-nilai', ['periode_id' => $penempatan->periode_pkl_id])->with('status', 'Kunci nilai dibuka kembali dengan alasan tercatat. Pembimbing dapat memperbarui nilai.');
    }
}

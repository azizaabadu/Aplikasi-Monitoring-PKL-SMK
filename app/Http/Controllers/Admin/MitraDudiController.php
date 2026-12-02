<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MitraDudiController extends Controller
{
    public function index(): View
    {
        $periodePkl = $this->activePeriod();
        $activePeriodId = $periodePkl?->id;
        $dudis = Dudi::query()
            ->with(['kuotas' => function (HasMany $query) use ($activePeriodId): void {
                if ($activePeriodId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('periode_pkl_id', $activePeriodId);
            }])
            ->withCount(['penempatans as periode_penempatans_count' => function (Builder $query) use ($activePeriodId): void {
                if ($activePeriodId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('periode_pkl_id', $activePeriodId);
            }])
            ->orderBy('nama_dudi')
            ->get();
        $totalDudiAktif = Dudi::query()->where('aktif', true)->count();
        $totalDudiNonaktif = Dudi::query()->where('aktif', false)->count();
        $totalPembimbingDudi = User::query()->where('peran', 'pembimbing_dudi')->where('aktif', true)->count();
        $totalUsulanMitra = 0;
        $totalKuota = $activePeriodId === null
            ? 0
            : DudiKuota::query()->where('periode_pkl_id', $activePeriodId)->sum('kuota');
        $totalTerisi = $activePeriodId === null
            ? 0
            : Penempatan::query()->where('periode_pkl_id', $activePeriodId)->count();
        $persentaseTerisi = $totalKuota > 0 ? min(100, round($totalTerisi / $totalKuota * 100, 1)) : 0;

        return view('admin.dudi-mou', compact(
            'dudis',
            'periodePkl',
            'totalDudiAktif',
            'totalDudiNonaktif',
            'totalPembimbingDudi',
            'totalUsulanMitra',
            'totalKuota',
            'totalTerisi',
            'persentaseTerisi'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_dudi' => ['required', 'string', 'max:255'],
            'bidang_usaha' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'kontak' => ['required', 'string', 'max:50'],
            'jurusan' => ['required', 'string', 'max:100'],
            'kuota' => ['required', 'integer', 'between:1,65535'],
        ]);
        $periodePkl = $this->activePeriod();

        if ($periodePkl === null) {
            return back()->withErrors(['periode' => 'Atur periode PKL berstatus pengajuan atau berjalan sebelum menambah mitra.'])->withInput();
        }

        DB::transaction(function () use ($data, $periodePkl): void {
            $dudi = Dudi::query()->create([
                'nama_dudi' => $data['nama_dudi'],
                'bidang_usaha' => $data['bidang_usaha'],
                'alamat' => $data['alamat'],
                'kontak' => $data['kontak'],
                'jurusan' => $data['jurusan'],
                'kuota' => $data['kuota'],
                'aktif' => true,
            ]);

            $dudi->kuotas()->create([
                'periode_pkl_id' => $periodePkl->id,
                'kuota' => $data['kuota'],
            ]);
        });

        return to_route('admin.dudi-mou')->with('status', 'Mitra '.$data['nama_dudi'].' berhasil disimpan dan tersedia untuk penempatan.');
    }

    private function activePeriod(): ?PeriodePkl
    {
        return PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")
            ->latest('tanggal_mulai')
            ->first();
    }
}

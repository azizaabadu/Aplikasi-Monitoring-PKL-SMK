<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePkl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeriodeWebController extends Controller
{
    private const STATUSES = ['persiapan', 'pengajuan', 'berjalan', 'penilaian', 'selesai'];

    public function index(): View
    {
        $periodes = PeriodePkl::query()->latest('tanggal_mulai')->get();
        $periodeAktif = $periodes->firstWhere('status', 'berjalan');

        return view('admin.periode-pkl', compact('periodes', 'periodeAktif'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data): void {
            $this->closeOtherRunningPeriods($data['status']);
            PeriodePkl::query()->create($data);
        });

        return to_route('admin.periode-pkl.page')->with('status', 'Periode PKL berhasil ditambahkan.');
    }

    public function update(Request $request, PeriodePkl $periodePkl): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $periodePkl): void {
            $this->closeOtherRunningPeriods($data['status'], $periodePkl);
            $periodePkl->update($data);
        });

        return to_route('admin.periode-pkl.page')->with('status', 'Perubahan periode berhasil disimpan.');
    }

    private function closeOtherRunningPeriods(string $status, ?PeriodePkl $current = null): void
    {
        if ($status === 'berjalan') {
            PeriodePkl::query()
                ->where('status', 'berjalan')
                ->when($current !== null, fn ($query) => $query->where('id', '<>', $current->id))
                ->update(['status' => 'selesai']);
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/', 'max:20'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'nilai_dirilis' => ['required', 'boolean'],
            'maks_pilihan_mitra' => ['required', 'integer', 'between:1,255'],
            'batas_hari_tidak_isi' => ['required', 'integer', 'between:0,30'],
            'batas_hari_isi_mundur' => ['required', 'integer', 'between:0,30'],
        ]);
    }
}

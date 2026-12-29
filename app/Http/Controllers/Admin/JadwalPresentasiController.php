<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePkl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalPresentasiController extends Controller
{
    public function index(Request $request): View
    {
        $periodes = PeriodePkl::query()
            ->withCount([
                'penempatans as penempatan_disetujui_count' => fn (Builder $query): Builder => $query->where('status', 'disetujui'),
                'penempatans as bab1_started_count' => fn (Builder $query): Builder => $query
                    ->where('status', 'disetujui')
                    ->whereNotNull('bab1_started_at'),
            ])
            ->latest('tanggal_mulai')
            ->get();

        $selectedPeriod = null;
        $studentPlacements = collect();

        if ($request->query('periode_id') !== null) {
            $validated = $request->validate([
                'periode_id' => ['required', 'integer'],
            ]);
            $selectedPeriod = PeriodePkl::query()->findOrFail($validated['periode_id']);
            $studentPlacements = $selectedPeriod->penempatans()
                ->where('status', 'disetujui')
                ->with('siswa:id,nama,nis')
                ->orderBy('siswa_id')
                ->get(['id', 'siswa_id', 'periode_pkl_id', 'bab1_started_at']);
        }

        return view('admin.jadwal-presentasi', compact('periodes', 'selectedPeriod', 'studentPlacements'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'periode_pkl_id' => ['required', 'integer'],
            'presentasi_at' => ['nullable', 'date'],
            'presentasi_lokasi' => ['nullable', 'string', 'max:255', 'required_with:presentasi_at'],
            'catatan_presentasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $periodePkl = PeriodePkl::query()->findOrFail($validated['periode_pkl_id']);
        $isScheduled = filled($validated['presentasi_at'] ?? null);

        $periodePkl->update([
            'presentasi_at' => $isScheduled ? $validated['presentasi_at'] : null,
            'presentasi_lokasi' => $isScheduled ? $validated['presentasi_lokasi'] : null,
            'catatan_presentasi' => $isScheduled ? ($validated['catatan_presentasi'] ?? null) : null,
        ]);

        $message = $isScheduled
            ? 'Jadwal presentasi berhasil disimpan.'
            : 'Jadwal presentasi berhasil dihapus.';

        return to_route('admin.jadwal-presentasi', ['periode_id' => $periodePkl->id])
            ->with('status', $message);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Support\TenantContext;
use Illuminate\View\View;

class DudiFeedbackController extends Controller
{
    public function index(): View
    {
        $schoolId = app(TenantContext::class)->sekolahId();
        $dudis = Dudi::query()
            ->where(function ($query) use ($schoolId): void {
                $query->where('dibuat_oleh_sekolah_id', $schoolId)
                    ->orWhereHas('kemitraanSekolah', fn ($partnerships) => $partnerships->where('sekolah_id', $schoolId));
            })
            ->with(['feedback' => fn ($query) => $query
                ->where('sekolah_id', $schoolId)
                ->with(['siswa.user', 'penulis'])
                ->latest()])
            ->orderBy('nama_dudi')
            ->get();
        $generalFeedback = DudiFeedback::query()
            ->whereNull('dudi_id')
            ->with(['siswa.user', 'penulis'])
            ->latest()
            ->get();

        return view('admin.umpan-balik', [
            'dudis' => $dudis,
            'generalFeedback' => $generalFeedback,
            'feedbackCount' => $dudis->sum(fn (Dudi $dudi): int => $dudi->feedback->count()) + $generalFeedback->count(),
        ]);
    }
}

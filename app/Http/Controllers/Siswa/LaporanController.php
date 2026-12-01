<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __invoke(Request $request): View
    {
        $siswa = Siswa::query()
            ->where('user_id', $request->user()->id)
            ->with(['dudi', 'penilaians'])
            ->withCount([
                'absensis',
                'jurnals',
                'jurnals as jurnals_disetujui_count' => fn ($query) => $query->where('status', 'Disetujui'),
            ])
            ->firstOrFail();

        $absensiByStatus = $siswa->absensis()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $penempatanAktif = $siswa->penempatans()->with(['dudi', 'periodePkl'])->latest()->first();
        $absensis = $siswa->absensis()->latest('tanggal')->paginate(10, ['*'], 'presensi');
        $jurnals = $siswa->jurnals()->latest('tanggal')->paginate(10, ['*'], 'logbook');

        return view('siswa.laporan', compact('siswa', 'absensiByStatus', 'penempatanAktif', 'absensis', 'jurnals'));
    }
}

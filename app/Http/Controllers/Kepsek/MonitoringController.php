<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $periodeId = $request->query('periode_id');
        $periodes = collect();
        $selectedPeriode = null;

        if (Schema::hasTable('periodes')) {
            $periodes = DB::table('periodes')->orderByDesc('id')->get();
            if ($periodeId) {
                $selectedPeriode = $periodes->firstWhere('id', (int) $periodeId) ?? $periodes->first();
            } else {
                $selectedPeriode = $periodes->firstWhere('is_active', 1) ?? $periodes->first();
            }
        }

        return view('kepsek.monitoring', [
            'periodes'        => $periodes,
            'selectedPeriode' => $selectedPeriode,
            'periodeId'       => $selectedPeriode->id ?? $periodeId,
        ]);
    }
}

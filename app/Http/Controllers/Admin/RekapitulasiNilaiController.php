<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapitulasiNilaiController extends Controller
{
    public function __invoke(Request $request): View
    {
        $siswas = Siswa::query()
            ->with([
                'dudi:id,nama_dudi',
                'penilaians',
                'dudiFeedbacks' => fn ($query) => $query->with('dudi:id,nama_dudi')->latest(),
            ])
            ->when($request->filled('search'), fn ($query) => $query->where('nama', 'like', '%'.$request->string('search')->toString().'%'))
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return view('admin.rekapitulasi-nilai', compact('siswas'));
    }
}

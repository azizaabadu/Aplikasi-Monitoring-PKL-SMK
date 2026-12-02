<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DudiFeedback;
use Illuminate\View\View;

class DudiFeedbackController extends Controller
{
    public function index(): View
    {
        $feedbacks = DudiFeedback::query()
            ->with(['siswa.user', 'dudi', 'penulis'])
            ->latest()
            ->paginate(20);

        return view('admin.umpan-balik', compact('feedbacks'));
    }
}

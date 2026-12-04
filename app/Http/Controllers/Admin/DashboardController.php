<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $roleStats = User::query()
            ->selectRaw('peran, COUNT(*) as total, SUM(CASE WHEN aktif = 1 THEN 1 ELSE 0 END) as aktif')
            ->groupBy('peran')
            ->get()
            ->keyBy('peran');

        $roles = collect(User::ROLES)->map(fn (string $label, string $role): array => [
            'role' => $role,
            'label' => $label,
            'total' => (int) ($roleStats->get($role)?->total ?? 0),
            'aktif' => (int) ($roleStats->get($role)?->aktif ?? 0),
        ])->values();

        return view('admin.dashboard', [
            'totalAccounts' => User::query()->count(),
            'activeAccounts' => User::query()->where('aktif', true)->count(),
            'inactiveAccounts' => User::query()->where('aktif', false)->count(),
            'roles' => $roles,
            'recentAccounts' => User::query()->latest()->take(8)->get(['id', 'name', 'username', 'peran', 'aktif', 'created_at']),
        ]);
    }
}

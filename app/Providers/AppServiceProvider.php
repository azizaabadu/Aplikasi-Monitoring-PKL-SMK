<?php

namespace App\Providers;

use App\Models\Pemberitahuan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer([
            'layouts.guru',
            'layouts.student',
            'layouts.dudi',
            'layouts.kepsek',
            'layouts.orangtua',
        ], function (ViewInstance $view): void {
            $user = Auth::user();
            $unreadCount = 0;

            if ($user !== null) {
                $targetRole = $user->peran === 'kepsek' ? 'kepala_sekolah' : $user->peran;
                $unreadCount = Pemberitahuan::query()
                    ->terbit()
                    ->where(fn ($query) => $query->whereNull('target_peran')->orWhere('target_peran', $targetRole))
                    ->whereNotIn('id', DB::table('pemberitahuan_dibaca')
                        ->where('user_id', $user->id)
                        ->select('pemberitahuan_id'))
                    ->count();
            }

            $view->with('jumlahPemberitahuanBelumDibaca', $unreadCount);
        });
    }
}

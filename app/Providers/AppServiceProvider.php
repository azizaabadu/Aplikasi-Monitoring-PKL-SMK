<?php

namespace App\Providers;

use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Pemberitahuan;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Support\ParentNotificationFeed;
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
            $dudiNavigationCounts = [];

            if ($user !== null) {
                $targetRole = $user->peran === 'kepsek' ? 'kepala_sekolah' : $user->peran;
                $unreadCount = Pemberitahuan::query()
                    ->terbit()
                    ->where(fn ($query) => $query->whereNull('target_peran')->orWhere('target_peran', $targetRole))
                    ->whereNotIn('id', DB::table('pemberitahuan_dibaca')
                        ->where('user_id', $user->id)
                        ->select('pemberitahuan_id'))
                    ->count();

                if ($user->peran === 'orang_tua') {
                    $unreadCount += app(ParentNotificationFeed::class)->unreadCount($user);
                }

                if ($user->peran === 'pembimbing_dudi') {
                    $dudi = $user->dudiProfiles()->where('dudis.aktif', true)->first();

                    if ($dudi !== null) {
                        $periods = PeriodePkl::query()
                            ->whereHas('penempatans', fn ($query) => $query->where('dudi_id', $dudi->id))
                            ->orderByDesc('tanggal_mulai')
                            ->get(['id', 'status', 'tanggal_mulai']);
                        $assessmentPeriodId = $periods->firstWhere('status', 'berjalan')?->id ?? $periods->first()?->id;
                        $pendingPlacements = $dudi->penempatans()
                            ->where('status', 'menunggu_dudi')
                            ->count();
                        $pendingLogbooks = Jurnal::query()
                            ->where('is_draft', false)
                            ->where('status', 'Pending')
                            ->whereHas('siswa.penempatans', fn ($query) => $query
                                ->where('dudi_id', $dudi->id)
                                ->where('status', 'disetujui')
                                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                                    ->whereColumn('jurnals.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                                    ->whereColumn('jurnals.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
                            ->count();
                        $unreadAttendanceIds = DB::table('dudi_menu_dibaca')
                            ->where('user_id', $user->id)
                            ->where('menu', 'kehadiran')
                            ->select('item_id');
                        $unreadAttendance = Absensi::query()
                            ->whereHas('siswa.penempatans', fn ($query) => $query
                                ->where('dudi_id', $dudi->id)
                                ->where('status', 'disetujui')
                                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                                    ->whereColumn('absensis.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                                    ->whereColumn('absensis.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
                            ->whereNotIn('absensis.id', $unreadAttendanceIds)
                            ->count();
                        $unresolvedFeedback = $dudi->feedback()->where('status', 'baru')->count();
                        $readAssessmentIds = DB::table('dudi_menu_dibaca')
                            ->where('user_id', $user->id)
                            ->where('menu', 'penilaian')
                            ->select('item_id');
                        $unreadAssessments = Penempatan::query()
                            ->where('dudi_id', $dudi->id)
                            ->where('status', 'disetujui')
                            ->when($assessmentPeriodId, fn ($query) => $query->where('periode_pkl_id', $assessmentPeriodId))
                            ->whereNotExists(fn ($query) => $query
                                ->selectRaw('1')
                                ->from('penilaians')
                                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                                ->where('penilaians.penilai', 'Industri'))
                            ->whereNotIn('penempatans.id', $readAssessmentIds)
                            ->count();

                        $dudiNavigationCounts = [
                            'penempatan' => $pendingPlacements,
                            'logbook' => $pendingLogbooks,
                            'kehadiran' => $unreadAttendance,
                            'feedback' => $unresolvedFeedback,
                            'penilaian' => $unreadAssessments,
                        ];
                        $unreadCount += $pendingPlacements + $pendingLogbooks;
                    }
                }
            }

            $view->with('jumlahPemberitahuanBelumDibaca', $unreadCount);
            $view->with('dudiNavigationCounts', $dudiNavigationCounts);
        });
    }
}

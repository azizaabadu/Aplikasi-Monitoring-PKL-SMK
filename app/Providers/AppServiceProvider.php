<?php

namespace App\Providers;

use App\Models\Absensi;
use App\Models\AbsensiPeringatan;
use App\Models\DudiSekolah;
use App\Models\Jurnal;
use App\Models\ParentMessage;
use App\Models\Pemberitahuan;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Support\ActivityNotificationFeed;
use App\Support\AttendanceAlertService;
use App\Support\ParentNotificationFeed;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn (): TenantContext => new TenantContext);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(Str::lower($request->input('username', '')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('admin-registration', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        View::composer([
            'layouts.admin',
            'layouts.guru',
            'layouts.student',
            'layouts.dudi',
            'layouts.kepsek',
            'layouts.orangtua',
        ], function (ViewInstance $view): void {
            $user = Auth::user();
            $unreadCount = 0;
            $unreadParentMessageCount = 0;
            $dudiNavigationCounts = [];
            $dashboardNavigationCounts = [];

            if ($user !== null) {
                if (in_array($user->peran, ['orang_tua', 'guru', 'pembimbing_dudi'], true)) {
                    $unreadParentMessageCount = ParentMessage::query()
                        ->whereHas('conversation', fn ($query) => $query->where('peran_penerima', 'dudi'))
                        ->whereNull('dibaca_pada')
                        ->where('pengirim_id', '!=', $user->id)
                        ->whereHas('conversation', fn ($query) => $query
                            ->where('orang_tua_id', $user->id)
                            ->orWhere('penerima_id', $user->id))
                        ->count();
                }

                $activityNotificationFeed = app(ActivityNotificationFeed::class);
                $parentNotificationFeed = app(ParentNotificationFeed::class);
                $activityNotifications = $activityNotificationFeed->forUser($user);
                $parentNotifications = $user->peran === 'orang_tua'
                    ? $parentNotificationFeed->forParent($user)
                    : collect();

                if ($user->peran !== 'pembimbing_dudi') {
                    $routeName = request()->route()?->getName();
                    $activityNotificationFeed->markMenuAsRead($user, $routeName, $activityNotifications);

                    if ($user->peran === 'orang_tua') {
                        $parentNotificationFeed->markMenuAsRead($user, $routeName, $parentNotifications);
                    }

                    $menuTypeCounts = $activityNotificationFeed->unreadCountsByType($user, $activityNotifications);
                    if ($user->peran === 'orang_tua') {
                        foreach ($parentNotificationFeed->unreadCountsByType($user, $parentNotifications) as $type => $count) {
                            $menuTypeCounts[$type] = ($menuTypeCounts[$type] ?? 0) + $count;
                        }
                    }

                    $dashboardNavigationCounts = [
                        'attendance' => $menuTypeCounts['attendance'] ?? 0,
                        'logbook' => $menuTypeCounts['journal'] ?? 0,
                        'feedback' => $menuTypeCounts['feedback'] ?? 0,
                        'assessment' => ($menuTypeCounts['assessment'] ?? 0) + ($menuTypeCounts['certificate'] ?? 0),
                        'placement' => $menuTypeCounts['placement'] ?? 0,
                        'monitoring' => $menuTypeCounts['visit'] ?? 0,
                    ];
                }

                $targetRole = $user->peran;
                $announcementQuery = Pemberitahuan::query()
                    ->terbit()
                    ->where(fn ($query) => $query->whereNull('target_peran')->orWhere('target_peran', $targetRole));

                if ($user->peran === 'pembimbing_dudi') {
                    $dudiIds = $user->dudiProfiles()->where('dudis.aktif', true)->pluck('dudis.id')->map(fn ($id): int => (int) $id)->all();
                    $directDudiId = $user->dudi()->where('aktif', true)->value('id');
                    if ($directDudiId !== null) {
                        $dudiIds[] = (int) $directDudiId;
                    }
                    $announcementQuery->whereExists(fn ($partnership) => $partnership->selectRaw('1')
                        ->from('dudi_sekolah')
                        ->whereColumn('dudi_sekolah.sekolah_id', 'pemberitahuan.sekolah_id')
                        ->whereIn('dudi_sekolah.dudi_id', array_values(array_unique($dudiIds)))
                        ->where('dudi_sekolah.status', 'aktif'));
                }

                $unreadCount = $announcementQuery
                    ->whereNotIn('id', DB::table('pemberitahuan_dibaca')
                        ->where('user_id', $user->id)
                        ->select('pemberitahuan_id'))
                    ->count();

                if ($user->peran === 'orang_tua') {
                    $unreadCount += $parentNotificationFeed->unreadCount($user, $parentNotifications);
                }

                $unreadCount += $activityNotificationFeed->unreadCount($user, $activityNotifications);
                $unreadCount += AbsensiPeringatan::query()
                    ->where('user_id', $user->id)
                    ->whereNull('read_at')
                    ->count();

                if ($user->peran === 'pembimbing_dudi') {
                    $dudi = $user->dudiProfiles()->where('dudis.aktif', true)->first();

                    if ($dudi !== null) {
                        $periods = PeriodePkl::query()
                            ->whereHas('penempatans', fn ($query) => $query->forDudi($dudi->id))
                            ->orderByDesc('tanggal_mulai')
                            ->get(['id', 'status', 'tanggal_mulai']);
                        $assessmentPeriodId = $periods->firstWhere('status', 'berjalan')?->id ?? $periods->first()?->id;
                        $pendingPlacements = Penempatan::query()
                            ->forDudi($dudi->id)
                            ->where('status', 'menunggu_dudi')
                            ->count();
                        $pendingLogbooks = Jurnal::query()
                            ->forDudi($dudi->id)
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
                            ->forDudi($dudi->id)
                            ->whereHas('siswa.penempatans', fn ($query) => $query
                                ->where('dudi_id', $dudi->id)
                                ->where('status', 'disetujui')
                                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                                    ->whereColumn('absensis.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                                    ->whereColumn('absensis.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
                            ->whereNotIn('absensis.id', $unreadAttendanceIds)
                            ->count();
                        $activePartnerSchoolIds = DudiSekolah::query()
                            ->where('dudi_id', $dudi->id)
                            ->where('status', 'aktif')
                            ->select('sekolah_id');
                        $unresolvedFeedback = $dudi->feedback()
                            ->whereIn('sekolah_id', $activePartnerSchoolIds)
                            ->where('status', 'baru')
                            ->count();
                        $readAssessmentIds = DB::table('dudi_menu_dibaca')
                            ->where('user_id', $user->id)
                            ->where('menu', 'penilaian')
                            ->select('item_id');
                        $unreadAssessments = Penempatan::query()
                            ->forDudi($dudi->id)
                            ->where('dudi_id', $dudi->id)
                            ->where('status', 'disetujui')
                            ->when($assessmentPeriodId, fn ($query) => $query->where('periode_pkl_id', $assessmentPeriodId))
                            ->whereNotExists(fn ($query) => $query
                                ->selectRaw('1')
                                ->from('penilaians')
                                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                                ->whereColumn('penilaians.sekolah_id', 'penempatans.sekolah_id')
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
            $view->with('unreadParentMessageCount', $unreadParentMessageCount);
            $view->with('dudiNavigationCounts', $dudiNavigationCounts);
            $view->with('dashboardNavigationCounts', $dashboardNavigationCounts);
            $view->with('sekolahAktif', $user?->peran === 'pembimbing_dudi' ? null : $user?->sekolah);
        });

        View::composer('siswa.penempatan', function (ViewInstance $view): void {
            $user = Auth::user();
            $siswa = $user?->siswa;
            $penempatan = $siswa?->penempatans()
                ->with('periodePkl')
                ->where('status', 'disetujui')
                ->orderByDesc('id')
                ->first();

            $view->with('siswa', $siswa);
            $view->with('penempatan', $penempatan);
            $view->with('sekolahAktif', $user?->peran === 'pembimbing_dudi' ? null : $user?->sekolah);
        });

        View::composer([
            'siswa.dashboard',
            'orangtua.dashboard',
            'guru.dashboard',
        ], function (ViewInstance $view): void {
            $user = Auth::user();
            $attendanceWarnings = $user !== null
                ? app(AttendanceAlertService::class)->warningsFor($user)
                : collect();

            $view->with('attendanceWarnings', $attendanceWarnings);
        });
    }
}

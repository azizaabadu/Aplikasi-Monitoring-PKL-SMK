<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AbsensiPeringatan;
use App\Models\DudiFeedback;
use App\Models\Jurnal;
use App\Models\OrangTua;
use App\Models\Pemberitahuan;
use App\Models\Penempatan;
use App\Models\Siswa;
use App\Models\User;
use App\Support\ActivityNotificationFeed;
use App\Support\AttendanceAlertService;
use App\Support\ParentNotificationFeed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardToolsController extends Controller
{
    public function search(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $user = $request->user();
        $term = trim($validated['q']);
        $pattern = '%'.$term.'%';
        $students = $this->studentsFor($user);
        $studentMatches = (clone $students)
            ->where(function ($query) use ($pattern, $user): void {
                $query->where('nama', 'like', $pattern)
                    ->orWhere('nis', 'like', $pattern)
                    ->orWhere('kelas', 'like', $pattern)
                    ->orWhere('jurusan', 'like', $pattern);

                $query->orWhereHas('penempatans', function ($placementQuery) use ($pattern, $user): void {
                    $placementQuery->where('status', 'disetujui')
                        ->whereHas('dudi', fn ($dudiQuery) => $dudiQuery->where('nama_dudi', 'like', $pattern));

                    if ($user->peran === 'pembimbing_dudi') {
                        $placementQuery->whereIn('dudi_id', $this->dudiIdsFor($user));
                    }
                });
            })
            ->with(['penempatans' => fn ($placementQuery) => $placementQuery
                ->where('status', 'disetujui')
                ->latest()
                ->with('dudi:id,nama_dudi')])
            ->orderBy('nama')
            ->take(20)
            ->get();
        $studentIds = (clone $students)->select('id');
        $logbookMatches = Jurnal::query()
            ->whereIn('siswa_id', $studentIds)
            ->where('is_draft', false)
            ->when($user->peran === 'orang_tua', fn (Builder $query) => $query->where('status', 'Disetujui'))
            ->where(function ($query) use ($pattern, $user): void {
                $query->where('kegiatan', 'like', $pattern)
                    ->orWhere('hasil', 'like', $pattern);

                if ($user->peran !== 'orang_tua') {
                    $query->orWhere('kendala', 'like', $pattern);
                }
            })
            ->with('siswa:id,nama')
            ->latest('tanggal')
            ->take(20)
            ->get();

        $results = $studentMatches->map(fn (Siswa $siswa): array => [
            'type' => 'Siswa',
            'title' => $siswa->nama,
            'detail' => implode(' · ', array_filter([
                $siswa->nis,
                $siswa->kelas,
                $siswa->penempatans->first()?->dudi?->nama_dudi,
            ])),
            'url' => $this->studentUrl($user->peran),
        ])->concat($logbookMatches->map(fn (Jurnal $jurnal): array => [
            'type' => 'Logbook',
            'title' => $jurnal->siswa?->nama.' · '.$jurnal->tanggal?->translatedFormat('d M Y'),
            'detail' => $jurnal->kegiatan,
            'url' => $this->logbookUrl($user->peran),
        ]));

        if (in_array($user->peran, ['guru', 'pembimbing_dudi', 'admin', 'kepala_sekolah'], true)) {
            $feedbackQuery = DudiFeedback::query()
                ->whereIn('siswa_id', (clone $students)->select('id'))
                ->where(function ($query) use ($pattern): void {
                    $query->where('judul', 'like', $pattern)->orWhere('deskripsi', 'like', $pattern);
                });

            if ($user->peran === 'pembimbing_dudi') {
                $dudiIds = $this->dudiIdsFor($user);
                $feedbackQuery->whereIn('dudi_id', $dudiIds)
                    ->whereExists(fn ($partnership) => $partnership->selectRaw('1')
                        ->from('dudi_sekolah')
                        ->whereColumn('dudi_sekolah.sekolah_id', 'dudi_feedback.sekolah_id')
                        ->whereColumn('dudi_sekolah.dudi_id', 'dudi_feedback.dudi_id')
                        ->whereIn('dudi_sekolah.dudi_id', $dudiIds)
                        ->where('dudi_sekolah.status', 'aktif'));
            }

            $feedbackMatches = $feedbackQuery->with('siswa:id,nama')
                ->latest()
                ->take(20)
                ->get();

            $results = $results->concat($feedbackMatches->map(fn (DudiFeedback $feedback): array => [
                'type' => 'Umpan balik DUDI',
                'title' => $feedback->judul,
                'detail' => ($feedback->siswa?->nama ?? 'Siswa').' · '.$feedback->kategori.' · '.$feedback->deskripsi,
                'url' => $this->feedbackUrl($user->peran),
            ]));
        }

        return view('shared.search', [
            'layout' => $this->layoutFor($user->peran),
            'query' => $term,
            'results' => $results->take(40),
        ]);
    }

    public function notifications(
        Request $request,
        ParentNotificationFeed $parentNotificationFeed,
        ActivityNotificationFeed $activityNotificationFeed,
        AttendanceAlertService $attendanceAlertService
    ): View {
        $user = $request->user();
        $attendanceAlertService->evaluateForUser($user);
        $notifications = collect();
        $targetRole = $user->peran;
        $announcementQuery = Pemberitahuan::query()
            ->terbit()
            ->where(fn ($query) => $query->whereNull('target_peran')->orWhere('target_peran', $targetRole))
            ->latest('published_at');

        if ($user->peran === 'pembimbing_dudi') {
            $dudiIds = $this->dudiIdsFor($user);
            $announcementQuery->whereExists(fn ($partnership) => $partnership->selectRaw('1')
                ->from('dudi_sekolah')
                ->whereColumn('dudi_sekolah.sekolah_id', 'pemberitahuan.sekolah_id')
                ->whereIn('dudi_sekolah.dudi_id', $dudiIds)
                ->where('dudi_sekolah.status', 'aktif'));
        }

        $announcements = $announcementQuery->take(20)->get();

        if ($announcements->isNotEmpty()) {
            DB::table('pemberitahuan_dibaca')->upsert(
                $announcements->map(fn (Pemberitahuan $announcement): array => [
                    'user_id' => $user->id,
                    'pemberitahuan_id' => $announcement->id,
                    'read_at' => now(),
                ])->all(),
                ['user_id', 'pemberitahuan_id'],
                ['read_at']
            );
        }

        foreach ($announcements as $announcement) {
            $details = [$announcement->isi];
            if ($announcement->tanggal_kegiatan !== null) {
                $details[] = 'Tanggal: '.$announcement->tanggal_kegiatan->translatedFormat('d F Y');
            }
            if ($announcement->lokasi !== null) {
                $details[] = 'Lokasi: '.$announcement->lokasi;
            }
            $notifications->push([
                'id' => 'announcement-'.$announcement->id,
                'title' => 'Pemberitahuan sekolah: '.$announcement->judul,
                'detail' => implode(' · ', $details),
                'url' => route('notifications').'#announcement-'.$announcement->id,
                'time' => $announcement->published_at,
            ]);
        }

        if ($user->peran === 'pembimbing_dudi') {
            $pendingPlacements = Penempatan::query()
                ->forDudis($this->dudiIdsFor($user))
                ->where('status', 'menunggu_dudi')
                ->with(['siswa:id,nama', 'periodePkl:id,tahun_ajaran', 'sekolah:id,nama_sekolah'])
                ->latest()
                ->take(10)
                ->get();
            foreach ($pendingPlacements as $placement) {
                $notifications->push([
                    'title' => 'Penempatan menunggu konfirmasi',
                    'detail' => ($placement->sekolah?->nama_sekolah ?? 'Sekolah mitra').' · '.($placement->siswa?->nama ?? 'Siswa').' · '.($placement->periodePkl?->tahun_ajaran ?? 'Periode PKL'),
                    'url' => route('dudi.penempatan'),
                    'time' => $placement->created_at,
                ]);
            }

        } elseif ($user->peran === 'siswa' && $siswa = $user->siswa) {
            if (! Absensi::query()->where('siswa_id', $siswa->id)->whereDate('tanggal', today())->exists()) {
                $notifications->push([
                    'title' => 'Check-in hari ini belum tercatat',
                    'detail' => 'Buka halaman check-in untuk mengirim presensi hari ini.',
                    'url' => route('siswa.checkin'),
                    'time' => null,
                ]);
            }
        } elseif ($user->peran === 'orang_tua') {
            $parentNotifications = $parentNotificationFeed->forParent($user);
            $parentNotificationFeed->markAsRead($user, $parentNotifications);
            $notifications = $notifications->concat($parentNotifications);
        } elseif ($user->peran === 'kepala_sekolah') {
            $alerts = Absensi::query()
                ->whereDate('tanggal', today())
                ->whereIn('status', ['Izin', 'Sakit', 'Alfa'])
                ->with('siswa:id,nama')
                ->latest()
                ->take(10)
                ->get();
            foreach ($alerts as $alert) {
                $notifications->push([
                    'title' => 'Kehadiran perlu ditinjau',
                    'detail' => ($alert->siswa?->nama ?? 'Siswa').' · '.$alert->status.' · '.($alert->lokasi ?: 'Hari ini'),
                    'url' => route('kepsek.monitoring'),
                    'time' => $alert->updated_at,
                ]);
            }
        }

        $attendanceWarnings = AbsensiPeringatan::query()
            ->where('user_id', $user->id)
            ->with('siswa:id,nama')
            ->latest()
            ->take(20)
            ->get();

        if ($attendanceWarnings->isNotEmpty()) {
            AbsensiPeringatan::query()
                ->whereIn('id', $attendanceWarnings->modelKeys())
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        foreach ($attendanceWarnings as $warning) {
            $notifications->push([
                'id' => 'attendance-alert-'.$warning->id,
                'title' => $warning->judul,
                'detail' => $warning->pesan,
                'url' => match ($user->peran) {
                    'siswa' => route('siswa.checkin'),
                    'orang_tua' => route('orangtua.kehadiran'),
                    'guru' => route('guru.presensi'),
                    default => route('dashboard'),
                },
                'time' => $warning->created_at,
                'severity' => $warning->tingkat,
            ]);
        }

        $activityNotifications = $activityNotificationFeed->forUser($user);
        $activityNotificationFeed->markAsRead($user, $activityNotifications);
        $notifications = $notifications->concat($activityNotifications);

        return view('shared.notifications', [
            'layout' => $this->layoutFor($user->peran),
            'notifications' => $notifications
                ->sortByDesc(fn (array $notification): int => $notification['time']?->getTimestamp() ?? 0)
                ->values(),
        ]);
    }

    private function studentsFor(User $user): Builder
    {
        $query = Siswa::query();

        return match ($user->peran) {
            'guru' => $query->where('guru_id', $user->guru?->id ?? 0),
            'pembimbing_dudi' => $query->forDudis($this->dudiIdsFor($user)),
            'siswa' => $query->where('user_id', $user->id),
            'orang_tua' => $query->whereIn('id', OrangTua::query()->where('user_id', $user->id)->select('siswa_id')),
            default => $query,
        };
    }

    /** @return array<int, int> */
    private function dudiIdsFor(User $user): array
    {
        $dudiIds = $user->dudiProfiles()->where('dudis.aktif', true)->pluck('dudis.id')->map(fn ($id): int => (int) $id);
        $directDudiId = $user->dudi()->where('aktif', true)->value('id');

        if ($directDudiId !== null) {
            $dudiIds->push((int) $directDudiId);
        }

        return $dudiIds->unique()->values()->all();
    }

    private function layoutFor(string $role): string
    {
        return match ($role) {
            'admin' => 'layouts.admin',
            'guru' => 'layouts.guru',
            'pembimbing_dudi' => 'layouts.dudi',
            'orang_tua' => 'layouts.orangtua',
            'kepala_sekolah' => 'layouts.kepsek',
            default => 'layouts.student',
        };
    }

    private function studentUrl(string $role): string
    {
        return match ($role) {
            'admin' => route('admin.manajemen-siswa'),
            'guru' => route('guru.siswa-dudi'),
            'pembimbing_dudi' => route('dudi.logbook'),
            'orang_tua' => route('orangtua.dashboard'),
            'kepala_sekolah' => route('kepsek.dashboard'),
            default => route('siswa.dashboard'),
        };
    }

    private function logbookUrl(string $role): string
    {
        return match ($role) {
            'admin' => route('admin.dashboard'),
            'guru' => route('guru.logbook'),
            'pembimbing_dudi' => route('dudi.logbook'),
            'orang_tua' => route('orangtua.logbook'),
            'kepala_sekolah' => route('kepsek.dashboard'),
            default => route('siswa.logbook'),
        };
    }

    private function feedbackUrl(string $role): string
    {
        return match ($role) {
            'guru' => route('guru.siswa-dudi'),
            'pembimbing_dudi' => route('dudi.feedback'),
            default => route('admin.dashboard'),
        };
    }
}

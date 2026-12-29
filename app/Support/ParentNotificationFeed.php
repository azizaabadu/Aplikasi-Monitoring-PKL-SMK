<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\DudiFeedback;
use App\Models\Jurnal;
use App\Models\OrangTua;
use App\Models\Penilaian;
use App\Models\SertifikatDudi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ParentNotificationFeed
{
    /**
     * @return Collection<int, array{id: string, key: string, title: string, detail: string, url: string, time: Carbon}>
     */
    public function forParent(User $parent): Collection
    {
        $updatedSince = now()->subDays(30);
        $notifications = collect();

        $attendances = Absensi::query()
            ->whereIn('siswa_id', $this->studentIdsFor($parent))
            ->where('updated_at', '>=', $updatedSince)
            ->with('siswa:id,nama')
            ->latest('updated_at')
            ->take(10)
            ->get();

        foreach ($attendances as $attendance) {
            $key = 'attendance:'.$attendance->id.':'.$attendance->updated_at->timestamp;
            $notifications->push($this->makeNotification(
                $key,
                'Presensi tercatat: '.$attendance->status,
                implode(' · ', array_filter([
                    $attendance->siswa?->nama ?? 'Anak',
                    $attendance->tanggal->translatedFormat('d M Y'),
                    $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : null,
                ])),
                route('orangtua.kehadiran'),
                $attendance->updated_at,
            ));
        }

        $approvedJournals = Jurnal::query()
            ->whereIn('siswa_id', $this->studentIdsFor($parent))
            ->where('status', 'Disetujui')
            ->where('is_draft', false)
            ->where('updated_at', '>=', $updatedSince)
            ->with('siswa:id,nama')
            ->latest('updated_at')
            ->take(10)
            ->get();

        foreach ($approvedJournals as $journal) {
            $key = 'journal:'.$journal->id.':'.$journal->updated_at->timestamp;
            $notifications->push($this->makeNotification(
                $key,
                'Logbook disetujui',
                ($journal->siswa?->nama ?? 'Anak').' · '.$journal->tanggal->translatedFormat('d M Y').' · '.$journal->kegiatan,
                route('orangtua.logbook'),
                $journal->updated_at,
            ));
        }

        $visibleFeedback = DudiFeedback::query()
            ->whereIn('siswa_id', $this->studentIdsFor($parent))
            ->where(function (Builder $query): void {
                $query->where('kategori', 'Apresiasi')
                    ->orWhere(function (Builder $actionableQuery): void {
                        $actionableQuery
                            ->whereIn('kategori', ['Saran perbaikan', 'Pelanggaran'])
                            ->whereIn('status', ['sedang ditindaklanjuti', 'selesai']);
                    });
            })
            ->where('updated_at', '>=', $updatedSince)
            ->with('siswa:id,nama')
            ->latest('updated_at')
            ->take(10)
            ->get();

        foreach ($visibleFeedback as $feedback) {
            $key = 'feedback:'.$feedback->id.':'.$feedback->updated_at->timestamp;
            $notifications->push($this->makeNotification(
                $key,
                'Umpan balik DUDI: '.$feedback->kategori,
                ($feedback->siswa?->nama ?? 'Anak').' · '.$feedback->judul,
                route('orangtua.dashboard'),
                $feedback->updated_at,
            ));
        }

        $releasedAssessments = Penilaian::query()
            ->whereIn('siswa_id', $this->studentIdsFor($parent))
            ->whereHas('periodePkl', fn (Builder $query) => $query->where(
                fn (Builder $releaseQuery) => $releaseQuery
                    ->whereNotNull('nilai_dirilis_at')
                    ->orWhere('nilai_dirilis', true),
            ))
            ->where(function (Builder $query) use ($updatedSince): void {
                $query->where('updated_at', '>=', $updatedSince)
                    ->orWhereHas('periodePkl', fn (Builder $periodQuery) => $periodQuery
                        ->where('updated_at', '>=', $updatedSince));
            })
            ->with(['siswa:id,nama', 'periodePkl:id,tahun_ajaran,updated_at'])
            ->latest('updated_at')
            ->get()
            ->unique(fn (Penilaian $assessment): string => $assessment->siswa_id.':'.$assessment->periode_pkl_id);

        foreach ($releasedAssessments->take(10) as $assessment) {
            $periodUpdatedAt = $assessment->periodePkl->updated_at;
            $time = $periodUpdatedAt !== null && $periodUpdatedAt->gt($assessment->updated_at)
                ? $periodUpdatedAt
                : $assessment->updated_at;
            $key = 'assessment:'.$assessment->siswa_id.':'.$assessment->periode_pkl_id.':'.$time->timestamp;
            $notifications->push($this->makeNotification(
                $key,
                'Nilai PKL tersedia',
                ($assessment->siswa?->nama ?? 'Anak').' · Tahun ajaran '.$assessment->periodePkl->tahun_ajaran,
                route('orangtua.penilaian', ['periode_id' => $assessment->periode_pkl_id]),
                $time,
            ));
        }

        $certificates = SertifikatDudi::query()
            ->whereIn('siswa_id', $this->studentIdsFor($parent))
            ->where('created_at', '>=', $updatedSince)
            ->with(['siswa:id,nama', 'dudi:id,nama_dudi'])
            ->latest()
            ->take(10)
            ->get();

        foreach ($certificates as $certificate) {
            $key = 'certificate:'.$certificate->id.':'.$certificate->created_at->timestamp;
            $notifications->push($this->makeNotification(
                $key,
                'Sertifikat digital tersedia',
                ($certificate->siswa?->nama ?? 'Anak').' · '.($certificate->dudi?->nama_dudi ?? 'DUDI'),
                route('sertifikat.index'),
                $certificate->created_at,
            ));
        }

        return $notifications
            ->sortByDesc(fn (array $notification): int => $notification['time']->getTimestamp())
            ->take(20)
            ->values();
    }

    public function unreadCount(User $parent, ?Collection $notifications = null): int
    {
        $notifications ??= $this->forParent($parent);

        if ($notifications->isEmpty()) {
            return 0;
        }

        $keys = $notifications->pluck('key');
        $readCount = DB::table('notifikasi_dibaca')
            ->where('user_id', $parent->id)
            ->whereIn('notification_key', $keys)
            ->distinct()
            ->count('notification_key');

        return $notifications->count() - $readCount;
    }

    /**
     * @param  Collection<int, array{id: string, key: string, title: string, detail: string, url: string, time: Carbon}>  $notifications
     */
    public function markAsRead(User $parent, Collection $notifications): void
    {
        if ($notifications->isEmpty()) {
            return;
        }

        DB::table('notifikasi_dibaca')->upsert(
            $notifications->map(fn (array $notification): array => [
                'user_id' => $parent->id,
                'notification_key' => $notification['key'],
                'read_at' => now(),
            ])->all(),
            ['user_id', 'notification_key'],
            ['read_at'],
        );
    }

    /** @return array<string, int> */
    public function unreadCountsByType(User $parent, ?Collection $notifications = null): array
    {
        $notifications ??= $this->forParent($parent);
        if ($notifications->isEmpty()) {
            return [];
        }

        $readKeys = DB::table('notifikasi_dibaca')
            ->where('user_id', $parent->id)
            ->whereIn('notification_key', $notifications->pluck('key'))
            ->pluck('notification_key')
            ->all();

        return $notifications
            ->reject(fn (array $notification): bool => in_array($notification['key'], $readKeys, true))
            ->countBy(fn (array $notification): string => explode(':', $notification['key'], 2)[0])
            ->all();
    }

    public function markMenuAsRead(User $parent, ?string $routeName, ?Collection $parentNotifications = null): void
    {
        $types = match ($routeName) {
            'orangtua.kehadiran' => ['attendance'],
            'orangtua.logbook' => ['journal'],
            'orangtua.penilaian' => ['assessment'],
            'sertifikat.index' => ['certificate'],
            default => [],
        };

        if ($types === []) {
            return;
        }

        $notifications = ($parentNotifications ?? $this->forParent($parent))
            ->filter(fn (array $notification): bool => in_array(explode(':', $notification['key'], 2)[0], $types, true));

        $this->markAsRead($parent, $notifications);
    }

    /**
     * @return Builder<OrangTua>
     */
    private function studentIdsFor(User $parent): Builder
    {
        return OrangTua::query()
            ->where('user_id', $parent->id)
            ->select('siswa_id');
    }

    /**
     * @return array{id: string, key: string, title: string, detail: string, url: string, time: Carbon}
     */
    private function makeNotification(string $key, string $title, string $detail, string $url, Carbon $time): array
    {
        return [
            'id' => str_replace(':', '-', $key),
            'key' => $key,
            'title' => $title,
            'detail' => $detail,
            'url' => $url,
            'time' => $time,
        ];
    }
}

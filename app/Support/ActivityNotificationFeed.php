<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\DudiFeedback;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\KunjunganMonitoring;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\SertifikatDudi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ActivityNotificationFeed
{
    /**
     * @return Collection<int, array{id: string, key: string, title: string, detail: string, url: string, time: Carbon}>
     */
    public function forUser(User $user): Collection
    {
        $since = now()->subDays(30);
        $studentIds = $this->studentIdsFor($user);
        $notifications = collect();

        if ($user->peran !== 'orang_tua') {
            $attendanceQuery = Absensi::query()
                ->whereIn('siswa_id', clone $studentIds)
                ->where('updated_at', '>=', $since);

            if ($user->peran === 'kepala_sekolah') {
                $attendanceQuery->where('status', 'Hadir');
            }

            $attendances = $attendanceQuery
                ->with('siswa:id,nama')
                ->latest('updated_at')
                ->take(20)
                ->get();

            foreach ($attendances as $attendance) {
                $notifications->push($this->makeNotification(
                    'attendance', $attendance->id, $attendance->updated_at,
                    'Check-in siswa: '.$attendance->status,
                    implode(' · ', array_filter([
                        $attendance->siswa?->nama ?? 'Siswa',
                        $attendance->tanggal?->translatedFormat('d M Y'),
                        $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : null,
                    ])),
                    $this->attendanceUrl($user->peran),
                ));
            }
        }

        if (in_array($user->peran, ['guru', 'siswa', 'admin', 'kepala_sekolah'], true)) {
            $certificates = SertifikatDudi::query()
                ->whereIn('siswa_id', clone $studentIds)
                ->where('created_at', '>=', $since)
                ->with(['siswa:id,nama', 'dudi:id,nama_dudi'])
                ->latest()
                ->take(20)
                ->get();
            $certificateUrl = match ($user->peran) {
                'guru' => route('guru.penilaian'),
                'siswa' => route('siswa.penilaian'),
                default => route('sertifikat.index'),
            };

            foreach ($certificates as $certificate) {
                $notifications->push($this->makeNotification(
                    'certificate', $certificate->id, $certificate->created_at,
                    'Sertifikat digital tersedia',
                    ($certificate->siswa?->nama ?? 'Siswa').' · '.($certificate->dudi?->nama_dudi ?? 'DUDI'),
                    $certificateUrl,
                ));
            }
        }

        $journals = Jurnal::query()
            ->whereIn('siswa_id', clone $studentIds)
            ->where('is_draft', false)
            ->where('updated_at', '>=', $since)
            ->where(function (Builder $query) use ($user): void {
                if ($user->peran === 'orang_tua') {
                    $query->where(function (Builder $parentQuery): void {
                        $parentQuery->where('status', 'Ditolak')
                            ->orWhere(function (Builder $commentQuery): void {
                                $commentQuery->where('status', '!=', 'Disetujui')
                                    ->whereNotNull('catatan_guru');
                            });
                    });
                } elseif ($user->peran === 'siswa') {
                    $query->whereIn('status', ['Pending', 'Disetujui', 'Ditolak']);
                } elseif ($user->peran === 'guru') {
                    $query->whereIn('status', ['Pending', 'Disetujui', 'Ditolak']);
                } elseif ($user->peran === 'pembimbing_dudi') {
                    $query->whereIn('status', ['Pending', 'Disetujui', 'Ditolak'])->orWhereNotNull('catatan_guru');
                } else {
                    $query->whereIn('status', ['Pending', 'Disetujui', 'Ditolak']);
                }
            })
            ->with('siswa:id,nama')
            ->latest('updated_at')
            ->take(20)
            ->get();

        foreach ($journals as $journal) {
            $notifications->push($this->makeNotification(
                'journal', $journal->id, $journal->updated_at,
                in_array($user->peran, ['siswa', 'orang_tua', 'pembimbing_dudi'], true)
                    && $journal->catatan_guru !== null && $journal->status === 'Pending'
                    ? 'Guru memberi umpan balik pada logbook'
                    : ($user->peran === 'siswa'
                    ? 'Logbook berhasil dikirim'
                    : match ($journal->status) {
                        'Pending' => match ($user->peran) {
                            'guru' => 'Logbook menunggu pemeriksaan',
                            'pembimbing_dudi' => 'Logbook menunggu pengesahan',
                            default => 'Logbook baru dari siswa',
                        },
                        'Disetujui' => 'Logbook disahkan DUDI',
                        'Ditolak' => 'Logbook memerlukan tindak lanjut',
                        default => 'Logbook baru dari siswa',
                    }),
                implode(' · ', array_filter([
                    $journal->siswa?->nama ?? 'Siswa',
                    $journal->tanggal?->translatedFormat('d M Y') ?? 'Tanpa tanggal',
                    $journal->kegiatan,
                    $journal->catatan_guru,
                ])),
                $this->logbookUrl($user->peran),
            ));
        }

        if ($user->peran !== 'orang_tua') {
            $assessments = Penilaian::query()
                ->whereIn('siswa_id', clone $studentIds)
                ->where('updated_at', '>=', $since)
                ->with(['siswa:id,nama', 'periodePkl:id,tahun_ajaran'])
                ->latest('updated_at')
                ->take(20)
                ->get();

            foreach ($assessments as $assessment) {
                if (($user->peran === 'guru' && $assessment->penilai !== 'Industri')
                    || ($user->peran === 'pembimbing_dudi' && $assessment->penilai !== 'Guru')) {
                    continue;
                }

                $notifications->push($this->makeNotification(
                    'assessment', $assessment->id, $assessment->updated_at,
                    'Nilai '.$assessment->penilai.' diperbarui',
                    implode(' · ', array_filter([
                        $assessment->siswa?->nama ?? 'Siswa',
                        $assessment->periodePkl?->tahun_ajaran,
                        'Teknis '.$assessment->nilai_teknis,
                        'Nonteknis '.$assessment->nilai_non_teknis,
                    ])),
                    $this->assessmentUrl($user->peran),
                ));
            }
        }

        if ($user->peran !== 'orang_tua') {
            $feedbackQuery = DudiFeedback::query()
                ->where('updated_at', '>=', $since)
                ->with(['siswa:id,nama', 'dudi:id,nama_dudi'])
                ->latest('updated_at');

            if (in_array($user->peran, ['guru', 'siswa'], true)) {
                $feedbackQuery->whereIn('siswa_id', clone $studentIds);
            } elseif ($user->peran === 'pembimbing_dudi') {
                $dudiIds = $this->dudiIdsFor($user);
                $feedbackQuery->whereIn('dudi_id', $dudiIds)
                    ->whereExists(fn ($partnership) => $partnership->selectRaw('1')
                        ->from('dudi_sekolah')
                        ->whereColumn('dudi_sekolah.sekolah_id', 'dudi_feedback.sekolah_id')
                        ->whereColumn('dudi_sekolah.dudi_id', 'dudi_feedback.dudi_id')
                        ->whereIn('dudi_sekolah.dudi_id', $dudiIds)
                        ->where('dudi_sekolah.status', 'aktif'))
                    ->whereNotNull('ditindaklanjuti_oleh');
            }

            if ($user->peran === 'pembimbing_dudi') {
                $feedbackQuery->where('status', '!=', 'baru');
            } elseif ($user->peran === 'siswa') {
                $feedbackQuery->where(function (Builder $query): void {
                    $query->where('kategori', 'Apresiasi')
                        ->orWhere(function (Builder $actionableQuery): void {
                            $actionableQuery->whereIn('kategori', ['Saran perbaikan', 'Pelanggaran'])
                                ->whereIn('status', ['sedang ditindaklanjuti', 'selesai']);
                        });
                });
            }

            foreach ($feedbackQuery->take(20)->get() as $feedback) {
                $notifications->push($this->makeNotification(
                    'feedback', $feedback->id, $feedback->updated_at,
                    'Umpan balik DUDI: '.$feedback->kategori,
                    implode(' · ', array_filter([
                        $feedback->siswa?->nama,
                        $feedback->dudi?->nama_dudi,
                        $feedback->judul,
                        $feedback->status,
                    ])),
                    $this->feedbackUrl($user->peran),
                ));
            }
        }

        if (in_array($user->peran, ['siswa', 'orang_tua', 'pembimbing_dudi', 'admin', 'kepala_sekolah'], true)) {
            $visits = KunjunganMonitoring::query()
                ->whereIn('siswa_id', clone $studentIds)
                ->where('updated_at', '>=', $since)
                ->with(['siswa:id,nama', 'dudi:id,nama_dudi'])
                ->latest('updated_at')
                ->take(20)
                ->get();

            foreach ($visits as $visit) {
                $notifications->push($this->makeNotification(
                    'visit', $visit->id, $visit->updated_at,
                    'Catatan kunjungan monitoring',
                    implode(' · ', array_filter([
                        $visit->siswa?->nama ?? 'Siswa',
                        $visit->dudi?->nama_dudi,
                        $visit->tanggal?->translatedFormat('d M Y'),
                        'Tindak lanjut: '.$visit->tindak_lanjut,
                    ])),
                    $this->visitUrl($user->peran),
                ));
            }
        }

        $placementQuery = Penempatan::query()
            ->whereIn('siswa_id', clone $studentIds)
            ->where('updated_at', '>=', $since)
            ->with(['siswa:id,nama', 'dudi:id,nama_dudi', 'periodePkl:id,tahun_ajaran'])
            ->latest('updated_at');

        if ($user->peran === 'pembimbing_dudi') {
            $placementQuery->forDudis($this->dudiIdsFor($user))
                ->where('status', '!=', 'menunggu_dudi');
        }

        foreach ($placementQuery->take(20)->get() as $placement) {
            if ($user->peran === 'orang_tua' && ! in_array($placement->status, ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui', 'ditolak'], true)) {
                continue;
            }

            $notifications->push($this->makeNotification(
                'placement', $placement->id, $placement->updated_at,
                'Status penempatan diperbarui',
                implode(' · ', array_filter([
                    $placement->siswa?->nama ?? 'Siswa',
                    $placement->dudi?->nama_dudi,
                    $placement->periodePkl?->tahun_ajaran,
                    str_replace('_', ' ', $placement->status),
                ])),
                $this->placementUrl($user->peran),
            ));
        }

        return $notifications
            ->sortByDesc(fn (array $notification): int => $notification['time']->getTimestamp())
            ->take(50)
            ->values();
    }

    public function unreadCount(User $user, ?Collection $notifications = null): int
    {
        $notifications ??= $this->forUser($user);
        if ($notifications->isEmpty()) {
            return 0;
        }

        $readKeys = DB::table('notifikasi_dibaca')
            ->where('user_id', $user->id)
            ->whereIn('notification_key', $notifications->pluck('key'))
            ->pluck('notification_key')
            ->all();

        return $notifications->count() - count($readKeys);
    }

    /** @param Collection<int, array{id: string, key: string, title: string, detail: string, url: string, time: Carbon}> $notifications */
    public function markAsRead(User $user, Collection $notifications): void
    {
        if ($notifications->isEmpty()) {
            return;
        }

        DB::table('notifikasi_dibaca')->upsert(
            $notifications->map(fn (array $notification): array => [
                'user_id' => $user->id,
                'notification_key' => $notification['key'],
                'read_at' => now(),
            ])->all(),
            ['user_id', 'notification_key'],
            ['read_at'],
        );
    }

    /** @return array<string, int> */
    public function unreadCountsByType(User $user, ?Collection $notifications = null): array
    {
        $notifications ??= $this->forUser($user);
        if ($notifications->isEmpty()) {
            return [];
        }

        $readKeys = DB::table('notifikasi_dibaca')
            ->where('user_id', $user->id)
            ->whereIn('notification_key', $notifications->pluck('key'))
            ->pluck('notification_key')
            ->all();

        return $notifications
            ->reject(fn (array $notification): bool => in_array($notification['key'], $readKeys, true))
            ->countBy(fn (array $notification): string => explode(':', $notification['key'], 2)[0])
            ->all();
    }

    public function markMenuAsRead(User $user, ?string $routeName, ?Collection $activityNotifications = null): void
    {
        $types = $this->typesForRoute($user, $routeName);
        if ($types === []) {
            return;
        }

        $notifications = ($activityNotifications ?? $this->forUser($user))
            ->filter(fn (array $notification): bool => in_array(explode(':', $notification['key'], 2)[0], $types, true));

        $this->markAsRead($user, $notifications);
    }

    /** @return array<int, string> */
    private function typesForRoute(User $user, ?string $routeName): array
    {
        return match ($user->peran) {
            'guru' => match ($routeName) {
                'guru.presensi' => ['attendance'],
                'guru.logbook' => ['journal'],
                'guru.feedback' => ['feedback'],
                'guru.penilaian' => ['assessment', 'certificate'],
                'sertifikat.index' => ['certificate'],
                default => [],
            },
            'siswa' => match ($routeName) {
                'siswa.checkin' => ['attendance'],
                'siswa.logbook' => ['journal'],
                'siswa.penempatan' => ['placement'],
                'siswa.penilaian' => ['assessment', 'certificate'],
                'sertifikat.index' => ['certificate'],
                default => [],
            },
            'admin' => match ($routeName) {
                'admin.feedback' => ['feedback'],
                'admin.monitoring-pembimbing' => ['attendance', 'visit'],
                'admin.manajemen-siswa' => ['placement'],
                'admin.rekapitulasi-nilai' => ['assessment'],
                'sertifikat.index' => ['certificate'],
                default => [],
            },
            'kepala_sekolah' => match ($routeName) {
                'kepsek.penempatan' => ['placement'],
                'kepsek.monitoring' => ['attendance', 'visit'],
                'kepsek.feedback' => ['feedback'],
                'kepsek.penilaian' => ['assessment'],
                default => [],
            },
            'orang_tua' => match ($routeName) {
                'orangtua.kehadiran' => ['attendance'],
                'orangtua.logbook' => ['journal'],
                'orangtua.penilaian' => ['assessment'],
                'orangtua.mitra' => ['placement'],
                'sertifikat.index' => ['certificate'],
                default => [],
            },
            default => [],
        };
    }

    /** @return Builder<Siswa> */
    private function studentIdsFor(User $user): Builder
    {
        $query = Siswa::query();

        return match ($user->peran) {
            'guru' => $query->where('guru_id', Guru::query()->where('user_id', $user->id)->value('id') ?? 0)->select('id'),
            'pembimbing_dudi' => $query->forDudis($this->dudiIdsFor($user))->select('id'),
            'siswa' => $query->where('user_id', $user->id)->select('id'),
            'orang_tua' => $query->whereIn('id', OrangTua::query()->where('user_id', $user->id)->select('siswa_id'))->select('id'),
            default => $query->select('id'),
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

    /** @return array{id: string, key: string, title: string, detail: string, url: string, time: Carbon} */
    private function makeNotification(string $type, int $id, Carbon $time, string $title, string $detail, string $url): array
    {
        $key = $type.':'.$id.':'.$time->timestamp;

        return ['id' => str_replace(':', '-', $key), 'key' => $key, 'title' => $title, 'detail' => $detail, 'url' => $url, 'time' => $time];
    }

    private function attendanceUrl(string $role): string
    {
        return match ($role) {
            'siswa' => route('siswa.checkin'),
            'guru' => route('guru.presensi'),
            'pembimbing_dudi' => route('dudi.kehadiran'),
            'kepala_sekolah' => route('kepsek.monitoring'),
            default => route('admin.dashboard'),
        };
    }

    private function logbookUrl(string $role): string
    {
        return match ($role) {
            'guru' => route('guru.logbook'),
            'pembimbing_dudi' => route('dudi.logbook'),
            'orang_tua' => route('orangtua.logbook'),
            'kepala_sekolah' => route('kepsek.dashboard'),
            default => route('admin.dashboard'),
        };
    }

    private function assessmentUrl(string $role): string
    {
        return match ($role) {
            'siswa' => route('siswa.penilaian'),
            'guru' => route('guru.penilaian'),
            'pembimbing_dudi' => route('dudi.penilaian'),
            'kepala_sekolah' => route('kepsek.penilaian'),
            default => route('admin.rekapitulasi-nilai'),
        };
    }

    private function feedbackUrl(string $role): string
    {
        return match ($role) {
            'guru' => route('guru.feedback'),
            'pembimbing_dudi' => route('dudi.feedback'),
            'siswa' => route('siswa.dashboard'),
            default => route('admin.dashboard'),
        };
    }

    private function visitUrl(string $role): string
    {
        return match ($role) {
            'siswa' => route('siswa.dashboard'),
            'orang_tua' => route('orangtua.dashboard'),
            'pembimbing_dudi' => route('dudi.dashboard'),
            'kepala_sekolah' => route('kepsek.monitoring'),
            default => route('admin.dashboard'),
        };
    }

    private function placementUrl(string $role): string
    {
        return match ($role) {
            'siswa' => route('siswa.penempatan'),
            'orang_tua' => route('orangtua.dashboard'),
            'guru' => route('guru.dashboard'),
            'pembimbing_dudi' => route('dudi.penempatan'),
            'kepala_sekolah' => route('kepsek.penempatan'),
            default => route('admin.dashboard'),
        };
    }
}

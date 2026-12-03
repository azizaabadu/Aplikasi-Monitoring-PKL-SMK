<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\DudiFeedback;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\OrangTua;
use App\Models\Pemberitahuan;
use App\Models\SertifikatDudi;
use App\Models\Siswa;
use App\Models\User;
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

                if ($user->peran === 'orang_tua') {
                    $query->orWhereHas('penempatans', fn ($placementQuery) => $placementQuery
                        ->where('status', 'disetujui')
                        ->whereHas('dudi', fn ($dudiQuery) => $dudiQuery->where('nama_dudi', 'like', $pattern)));
                } else {
                    $query->orWhereHas('dudi', fn ($dudiQuery) => $dudiQuery->where('nama_dudi', 'like', $pattern));
                }
            })
            ->with($user->peran === 'orang_tua'
                ? ['penempatans' => fn ($placementQuery) => $placementQuery
                    ->where('status', 'disetujui')
                    ->latest()
                    ->with('dudi:id,nama_dudi')]
                : ['dudi:id,nama_dudi'])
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
                $user->peran === 'orang_tua'
                    ? $siswa->penempatans->first()?->dudi?->nama_dudi
                    : $siswa->dudi?->nama_dudi,
            ])),
            'url' => $this->studentUrl($user->peran),
        ])->concat($logbookMatches->map(fn (Jurnal $jurnal): array => [
            'type' => 'Logbook',
            'title' => $jurnal->siswa?->nama.' · '.$jurnal->tanggal?->translatedFormat('d M Y'),
            'detail' => $jurnal->kegiatan,
            'url' => $this->logbookUrl($user->peran),
        ]));

        if (in_array($user->peran, ['guru', 'pembimbing_dudi', 'admin', 'kepala_sekolah', 'kepsek'], true)) {
            $feedbackMatches = DudiFeedback::query()
                ->whereIn('siswa_id', (clone $students)->select('id'))
                ->where(function ($query) use ($pattern): void {
                    $query->where('judul', 'like', $pattern)->orWhere('deskripsi', 'like', $pattern);
                })
                ->with('siswa:id,nama')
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

    public function notifications(Request $request): View
    {
        $user = $request->user();
        $notifications = collect();
        $targetRole = $user->peran === 'kepsek' ? 'kepala_sekolah' : $user->peran;
        $announcements = Pemberitahuan::query()
            ->terbit()
            ->where(fn ($query) => $query->whereNull('target_peran')->orWhere('target_peran', $targetRole))
            ->latest('published_at')
            ->take(20)
            ->get();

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

        if (in_array($user->peran, ['admin', 'kepala_sekolah', 'kepsek', 'guru', 'siswa', 'orang_tua'], true)) {
            $certificateQuery = SertifikatDudi::query()
                ->with(['siswa:id,nama,guru_id', 'dudi:id,nama_dudi'])
                ->latest()
                ->take(10);
            if ($user->peran === 'guru') {
                $certificateQuery->whereIn('siswa_id', Siswa::query()->where('guru_id', $user->guru?->id ?? 0)->select('id'));
            } elseif ($user->peran === 'siswa') {
                $certificateQuery->whereIn('siswa_id', Siswa::query()->where('user_id', $user->id)->select('id'));
            } elseif ($user->peran === 'orang_tua') {
                $certificateQuery->whereIn('siswa_id', OrangTua::query()->where('user_id', $user->id)->select('siswa_id'));
            }
            foreach ($certificateQuery->get() as $certificate) {
                $notifications->push([
                    'title' => 'Sertifikat digital tersedia',
                    'detail' => ($certificate->siswa?->nama ?? 'Siswa').' · '.($certificate->dudi?->nama_dudi ?? 'DUDI').' · halaman depan dan belakang',
                    'url' => route('sertifikat.index'),
                    'time' => $certificate->created_at,
                ]);
            }
        }

        if ($user->peran === 'guru' && $guru = Guru::query()->where('user_id', $user->id)->first()) {
            $feedbacks = DudiFeedback::query()
                ->where('status', 'baru')
                ->whereHas('siswa', fn ($query) => $query->where('guru_id', $guru->id))
                ->with(['siswa:id,nama', 'dudi:id,nama_dudi'])
                ->latest()
                ->take(5)
                ->get();
            foreach ($feedbacks as $feedback) {
                $notifications->push([
                    'title' => $feedback->kategori.' dari DUDI',
                    'detail' => $feedback->siswa?->nama.' · '.$feedback->judul.' · '.$feedback->dudi?->nama_dudi,
                    'url' => route('guru.siswa-dudi'),
                    'time' => $feedback->created_at,
                ]);
            }

            $pendingLogbooks = Jurnal::query()
                ->whereIn('siswa_id', Siswa::query()->where('guru_id', $guru->id)->select('id'))
                ->where('is_draft', false)
                ->where('status', 'Pending')
                ->count();
            if ($pendingLogbooks > 0) {
                $notifications->push([
                    'title' => 'Logbook menunggu pemeriksaan',
                    'detail' => $pendingLogbooks.' logbook siswa bimbingan menunggu ditinjau.',
                    'url' => route('guru.logbook'),
                    'time' => null,
                ]);
            }
        } elseif ($user->peran === 'pembimbing_dudi' && ($dudi = $user->dudiProfiles()->where('dudis.aktif', true)->first())) {
            $pendingPlacements = $dudi->penempatans()
                ->where('status', 'menunggu_dudi')
                ->with(['siswa:id,nama', 'periodePkl:id,tahun_ajaran'])
                ->latest()
                ->take(10)
                ->get();
            foreach ($pendingPlacements as $placement) {
                $notifications->push([
                    'title' => 'Penempatan menunggu konfirmasi',
                    'detail' => ($placement->siswa?->nama ?? 'Siswa').' · '.($placement->periodePkl?->tahun_ajaran ?? 'Periode PKL'),
                    'url' => route('dudi.penempatan'),
                    'time' => $placement->created_at,
                ]);
            }

            $pendingLogbooks = Jurnal::query()
                ->whereHas('siswa.penempatans', fn ($query) => $query
                    ->where('dudi_id', $dudi->id)
                    ->where('status', 'disetujui'))
                ->where('is_draft', false)
                ->where('status', 'Pending')
                ->with('siswa:id,nama')
                ->latest('tanggal')
                ->take(10)
                ->get();
            foreach ($pendingLogbooks as $logbook) {
                $notifications->push([
                    'title' => 'Logbook menunggu pengesahan',
                    'detail' => ($logbook->siswa?->nama ?? 'Siswa').' · '.$logbook->tanggal?->translatedFormat('d M Y'),
                    'url' => route('dudi.logbook'),
                    'time' => $logbook->created_at,
                ]);
            }
        } elseif ($user->peran === 'siswa' && $siswa = $user->siswa) {
            $recentLogbooks = Jurnal::query()
                ->where('siswa_id', $siswa->id)
                ->whereIn('status', ['Disetujui', 'Ditolak'])
                ->where('is_draft', false)
                ->latest('updated_at')
                ->take(5)
                ->get();
            foreach ($recentLogbooks as $logbook) {
                $notifications->push([
                    'title' => $logbook->status === 'Disetujui' ? 'Logbook disetujui' : 'Logbook perlu revisi',
                    'detail' => $logbook->tanggal?->translatedFormat('d M Y').' · '.$logbook->kegiatan,
                    'url' => route('siswa.logbook'),
                    'time' => $logbook->updated_at,
                ]);
            }

            if (! Absensi::query()->where('siswa_id', $siswa->id)->whereDate('tanggal', today())->exists()) {
                $notifications->push([
                    'title' => 'Check-in hari ini belum tercatat',
                    'detail' => 'Buka halaman check-in untuk mengirim presensi hari ini.',
                    'url' => route('siswa.checkin'),
                    'time' => null,
                ]);
            }
        } elseif ($user->peran === 'orang_tua') {
            $studentIds = OrangTua::query()->where('user_id', $user->id)->select('siswa_id');
            $alerts = Absensi::query()
                ->whereIn('siswa_id', $studentIds)
                ->whereDate('tanggal', today())
                ->whereIn('status', ['Izin', 'Sakit', 'Alfa'])
                ->with('siswa:id,nama')
                ->latest()
                ->take(5)
                ->get();
            foreach ($alerts as $alert) {
                $notifications->push([
                    'title' => 'Perlu perhatian: '.$alert->status,
                    'detail' => ($alert->siswa?->nama ?? 'Siswa').' · '.($alert->lokasi ?: 'Laporan kehadiran hari ini.'),
                    'url' => route('orangtua.kehadiran'),
                    'time' => $alert->updated_at,
                ]);
            }
        } elseif (in_array($user->peran, ['kepala_sekolah', 'kepsek'], true)) {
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
        } elseif ($user->peran === 'admin') {
            $newFeedbackCount = DudiFeedback::query()->where('status', 'baru')->count();
            $pendingLogbooks = Jurnal::query()->where('is_draft', false)->where('status', 'Pending')->count();
            if ($newFeedbackCount > 0) {
                $notifications->push([
                    'title' => 'Umpan balik DUDI baru',
                    'detail' => $newFeedbackCount.' catatan menunggu pemantauan.',
                    'url' => route('admin.dashboard'),
                    'time' => null,
                ]);
            }
            if ($pendingLogbooks > 0) {
                $notifications->push([
                    'title' => 'Logbook menunggu pengesahan',
                    'detail' => $pendingLogbooks.' logbook belum disahkan.',
                    'url' => route('admin.dashboard'),
                    'time' => null,
                ]);
            }
        }

        return view('shared.notifications', [
            'layout' => $this->layoutFor($user->peran),
            'notifications' => $notifications,
        ]);
    }

    private function studentsFor(User $user): Builder
    {
        $query = Siswa::query();

        return match ($user->peran) {
            'guru' => $query->where('guru_id', $user->guru?->id ?? 0),
            'pembimbing_dudi' => $query->where('dudi_id', $user->dudi?->id ?? 0),
            'siswa' => $query->where('user_id', $user->id),
            'orang_tua' => $query->whereIn('id', OrangTua::query()->where('user_id', $user->id)->select('siswa_id')),
            default => $query,
        };
    }

    private function layoutFor(string $role): string
    {
        return match ($role) {
            'admin' => 'layouts.admin',
            'guru' => 'layouts.guru',
            'pembimbing_dudi' => 'layouts.dudi',
            'orang_tua' => 'layouts.orangtua',
            'kepala_sekolah', 'kepsek' => 'layouts.kepsek',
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
            'kepala_sekolah', 'kepsek' => route('kepsek.dashboard'),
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
            'kepala_sekolah', 'kepsek' => route('kepsek.dashboard'),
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

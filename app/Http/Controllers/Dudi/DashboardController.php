<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiCancellationRequest;
use App\Models\DudiPartnershipRequest;
use App\Models\DudiSekolah;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\RubrikPenilaian;
use App\Models\Sekolah;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    private const GEOFENCE_RADIUS_METERS = 100;

    protected function dudiOrFail(Request $request): Dudi
    {
        $dudi = $request->user()->dudiProfiles()
            ->where(function ($query): void {
                $query->where('dudis.aktif', true)
                    ->orWhereHas('partnershipRequests', fn ($partnershipQuery) => $partnershipQuery->where('status', 'menunggu'));
            })
            ->first();

        abort_unless($dudi, 403, 'Profil mitra DUDI tidak ditemukan atau belum terhubung dengan akun Anda.');

        return $dudi;
    }

    protected function partnerSchools(Dudi $dudi): Collection
    {
        $schoolIds = DudiSekolah::query()
            ->where('dudi_id', $dudi->id)
            ->where('status', 'aktif')
            ->pluck('sekolah_id')
            ->filter()
            ->unique()
            ->values();

        if ($schoolIds->isEmpty()) {
            $schoolIds = Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->pluck('sekolah_id')
                ->filter()
                ->unique()
                ->values();
        }

        if ($schoolIds->isEmpty() && $dudi->sekolah_id) {
            $schoolIds = collect([(int) $dudi->sekolah_id]);
        }

        return Sekolah::query()
            ->whereIn('id', $schoolIds)
            ->where('aktif', true)
            ->orderBy('nama_sekolah')
            ->get();
    }

    protected function selectedPartnerSchoolId(Request $request, Collection $partnerSchools): ?int
    {
        $rawSchoolId = $request->query('sekolah_id', $request->input('sekolah_id'));
        if ($rawSchoolId === null || $rawSchoolId === '') {
            return null;
        }

        $schoolId = (int) $rawSchoolId;
        if ($schoolId <= 0 || ! $partnerSchools->contains('id', $schoolId)) {
            return null;
        }

        return $schoolId;
    }

    protected function defaultPeriod(Dudi $dudi, ?int $schoolId = null): ?PeriodePkl
    {
        return PeriodePkl::query()
            ->when($schoolId !== null, fn ($query) => $query->where('sekolah_id', $schoolId))
            ->whereIn('status', ['berjalan', 'pengajuan', 'persiapan', 'penilaian'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 WHEN status = 'pengajuan' THEN 1 WHEN status = 'persiapan' THEN 2 ELSE 3 END")
            ->latest('tanggal_mulai')
            ->first();
    }

    protected function assignedStudents(Dudi $dudi, ?int $periodId = null, ?int $schoolId = null, array $periodIdsBySchool = []): Builder
    {
        return Siswa::query()
            ->whereHas('penempatans', function (Builder $query) use ($dudi, $periodId, $schoolId, $periodIdsBySchool): void {
                $query->where('dudi_id', $dudi->id)
                    ->where('status', 'disetujui')
                    ->when($schoolId !== null, fn (Builder $q) => $q->where('sekolah_id', $schoolId))
                    ->when($periodId !== null, fn (Builder $q) => $q->where('periode_pkl_id', $periodId));

                if ($periodId === null && ! empty($periodIdsBySchool)) {
                    $this->constrainSchoolPeriods($query, $periodIdsBySchool, 'penempatans');
                }
            });
    }

    protected function constrainSchoolPeriods(mixed $query, array $periodIdsBySchool, string $table): mixed
    {
        if (empty($periodIdsBySchool)) {
            return $query;
        }

        return $query->where(function ($nested) use ($periodIdsBySchool, $table): void {
            foreach ($periodIdsBySchool as $schoolId => $periodId) {
                if ($periodId === null) {
                    continue;
                }
                $nested->orWhere(function ($item) use ($table, $schoolId, $periodId): void {
                    $item->where("{$table}.sekolah_id", (int) $schoolId)
                        ->where("{$table}.periode_pkl_id", (int) $periodId);
                });
            }
        });
    }

    protected function studentHasApprovedPlacement(Dudi $dudi, int $siswaId, ?int $periodId = null, ?int $schoolId = null): bool
    {
        return Penempatan::query()
            ->where('dudi_id', $dudi->id)
            ->where('siswa_id', $siswaId)
            ->where('status', 'disetujui')
            ->when($schoolId !== null, fn ($q) => $q->where('sekolah_id', $schoolId))
            ->when($periodId !== null, fn ($q) => $q->where('periode_pkl_id', $periodId))
            ->exists();
    }

    protected function journalBelongsToDudi(Dudi $dudi, Jurnal $jurnal): bool
    {
        return Penempatan::query()
            ->where('siswa_id', $jurnal->siswa_id)
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui')
            ->exists();
    }

    protected function markDudiMenuItemsAsRead(int $userId, string $menu, Builder|QueryBuilder $itemsQuery): void
    {
        // Hook opsional jika proyek memakai tabel penanda baca menu DUDI.
    }

    public function dashboard(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $partnerSchools = $this->partnerSchools($dudi);
        $selectedSchoolId = $this->selectedPartnerSchoolId($request, $partnerSchools);
        $pendingPartnershipRequest = $dudi->partnershipRequests()
            ->where('status', 'menunggu')
            ->whereHas('sekolah', fn ($query) => $query->where('aktif', true))
            ->with(['requester:id,name', 'sekolah:id,nama_sekolah'])
            ->latest('requested_at')
            ->first();
        $pendingCancellationRequest = $dudi->cancellationRequests()
            ->where('status', 'menunggu')
            ->whereHas('sekolah', fn ($query) => $query->where('aktif', true))
            ->with(['requester:id,name', 'sekolah:id,nama_sekolah'])
            ->latest('requested_at')
            ->first();
        $dashboardSchools = $selectedSchoolId === null
            ? $partnerSchools
            : $partnerSchools->where('id', $selectedSchoolId)->values();
        $periodIdsBySchool = $dashboardSchools->mapWithKeys(fn (Sekolah $school): array => [
            (int) $school->id => $this->defaultPeriod($dudi, (int) $school->id)?->id,
        ])->filter(fn (?int $periodId): bool => $periodId !== null)->all();
        $selectedPeriod = $selectedSchoolId === null ? null : $this->defaultPeriod($dudi, $selectedSchoolId);
        $periodId = $selectedPeriod?->id;
        $siswas = $this->assignedStudents($dudi, $periodId, $selectedSchoolId, $selectedSchoolId === null ? $periodIdsBySchool : [])
            ->with(['user', 'sekolah:id,nama_sekolah'])
            ->orderBy('nama')->get();
        $pendingLogbooksQuery = Jurnal::query()
            ->forDudi($dudi->id)
            ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->whereColumn('penempatans.sekolah_id', 'jurnals.sekolah_id')
                ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
                ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
                ->when($selectedSchoolId === null, fn ($query) => $this->constrainSchoolPeriods($query, $periodIdsBySchool, 'penempatans'))
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('jurnals.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('jurnals.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
            ->where('is_draft', false)
            ->where('status', 'Pending')
            ->when($selectedPeriod?->tanggal_mulai, fn ($query, $startDate) => $query->whereDate('tanggal', '>=', $startDate))
            ->when($selectedPeriod?->tanggal_selesai, fn ($query, $endDate) => $query->whereDate('tanggal', '<=', $endDate));
        $logbooks = (clone $pendingLogbooksQuery)
            ->with(['siswa.user', 'sekolah:id,nama_sekolah'])
            ->latest('tanggal')
            ->take(5)
            ->get();
        $pendingCount = $pendingLogbooksQuery->count();
        $assessedCount = Penempatan::query()
            ->forDudi($dudi->id)
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui')
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
            ->when($selectedSchoolId === null, fn ($query) => $this->constrainSchoolPeriods($query, $periodIdsBySchool, 'penempatans'))
            ->whereExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('penilaians')
                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                ->whereColumn('penilaians.sekolah_id', 'penempatans.sekolah_id')
                ->where('penilaians.penilai', 'Industri'))
            ->distinct()
            ->count('siswa_id');
        $attendanceRecords = Absensi::query()
            ->forDudi($dudi->id)
            ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->whereColumn('penempatans.sekolah_id', 'absensis.sekolah_id')
                ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
                ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
                ->when($selectedSchoolId === null, fn ($query) => $this->constrainSchoolPeriods($query, $periodIdsBySchool, 'penempatans'))
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('absensis.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('absensis.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
            ->whereDate('tanggal', today())
            ->when($selectedPeriod?->tanggal_mulai, fn ($query, $startDate) => $query->whereDate('tanggal', '>=', $startDate))
            ->when($selectedPeriod?->tanggal_selesai, fn ($query, $endDate) => $query->whereDate('tanggal', '<=', $endDate))
            ->with(['siswa:id,nama,kelas,jurusan', 'sekolah:id,nama_sekolah'])
            ->latest('jam_masuk')
            ->get();
        $attendanceToday = $attendanceRecords->where('status', 'Hadir')->count();
        $feedbackCount = $dudi->feedback()
            ->whereIn('sekolah_id', $partnerSchools->modelKeys())
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->where(fn ($query) => $query->whereNull('penempatan_id')->orWhereHas('penempatan', fn ($placement) => $placement
                ->forDudi($dudi->id)
                ->whereColumn('penempatans.sekolah_id', 'dudi_feedback.sekolah_id')))
            ->where('status', 'baru')
            ->when($periodId !== null, fn ($query) => $query->where(function ($feedbackQuery) use ($periodId): void {
                $feedbackQuery->whereHas('penempatan', fn ($placementQuery) => $placementQuery
                    ->where('periode_pkl_id', $periodId))
                    ->orWhereNull('penempatan_id');
            }))
            ->when($selectedSchoolId === null, fn ($query) => $query->where(function ($feedbackQuery) use ($periodIdsBySchool): void {
                $feedbackQuery->whereNull('penempatan_id')->orWhereHas('penempatan', fn ($placementQuery) => $this->constrainSchoolPeriods($placementQuery, $periodIdsBySchool, 'penempatans'));
            }))
            ->count();
        $pendingPlacements = $dudi->penempatans()
            ->forDudi($dudi->id)
            ->where('status', 'menunggu_dudi')
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
            ->when($selectedSchoolId === null, fn ($query) => $this->constrainSchoolPeriods($query, $periodIdsBySchool, 'penempatans'))
            ->with(['siswa:id,nama,nis,kelas,sekolah_id', 'siswa.sekolah:id,nama_sekolah', 'sekolah:id,nama_sekolah', 'periodePkl:id,tahun_ajaran'])
            ->latest()
            ->take(5)
            ->get();

        return view('dudi.dashboard', compact(
            'dudi',
            'selectedPeriod',
            'siswas',
            'logbooks',
            'pendingCount',
            'assessedCount',
            'attendanceToday',
            'attendanceRecords',
            'feedbackCount',
            'pendingPlacements',
            'pendingCancellationRequest',
            'pendingPartnershipRequest',
            'partnerSchools',
            'selectedSchoolId'
        ));
    }

    public function respondToPartnership(Request $request, DudiPartnershipRequest $dudiPartnershipRequest): RedirectResponse
    {
        $dudi = $request->user()->dudiProfiles()
            ->whereKey($dudiPartnershipRequest->dudi_id)
            ->where('dudis.aktif', true)
            ->whereHas('partnershipRequests', fn ($query) => $query
                ->whereKey($dudiPartnershipRequest->id)
                ->where('status', 'menunggu')
                ->whereHas('sekolah', fn ($schoolQuery) => $schoolQuery->where('aktif', true)))
            ->first();
        abort_unless($dudi, 403);

        $data = $request->validate([
            'response' => ['required', Rule::in(['dikonfirmasi', 'ditolak'])],
        ]);

        DB::transaction(function () use ($data, $dudiPartnershipRequest, $request, $dudi): void {
            $lockedRequest = DudiPartnershipRequest::query()
                ->lockForUpdate()
                ->findOrFail($dudiPartnershipRequest->id);
            abort_unless((int) $lockedRequest->dudi_id === (int) $dudi->id, 403);
            abort_unless($lockedRequest->status === 'menunggu', 409);

            $lockedDudi = Dudi::query()->lockForUpdate()->findOrFail($lockedRequest->dudi_id);
            $isLinkedAccount = (bool) $request->user()->aktif
                && ($lockedDudi->users()->whereKey($request->user()->id)->exists()
                    || (int) $lockedDudi->user_id === (int) $request->user()->id);
            abort_unless($lockedDudi->aktif && $isLinkedAccount, 403);
            if (! Sekolah::query()->whereKey($lockedRequest->sekolah_id)->where('aktif', true)->exists()) {
                throw ValidationException::withMessages([
                    'partnership' => 'Sekolah pengaju sedang tidak aktif. Pengajuan ini tidak dapat diterima.',
                ]);
            }

            $partnership = DudiSekolah::query()
                ->where('dudi_id', $lockedDudi->id)
                ->where('sekolah_id', $lockedRequest->sekolah_id)
                ->lockForUpdate()
                ->firstOrFail();
            $partnership->update(['status' => $data['response'] === 'dikonfirmasi' ? 'aktif' : 'ditolak']);

            $lockedRequest->update([
                'status' => $data['response'],
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
            ]);
        });

        return to_route('dudi.dashboard')->with('status', $data['response'] === 'dikonfirmasi'
            ? 'Pengajuan kemitraan diterima. Sekolah tersebut sekarang dapat menggunakan data DUDI.'
            : 'Pengajuan kemitraan ditolak. Kemitraan sekolah tersebut tidak diaktifkan.');
    }

    public function respondToCancellation(Request $request, DudiCancellationRequest $dudiCancellationRequest): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        abort_unless((int) $dudiCancellationRequest->dudi_id === (int) $dudi->id, 403);
        abort_unless(Sekolah::query()->whereKey($dudiCancellationRequest->sekolah_id)->where('aktif', true)->exists(), 404);
        abort_unless(DudiSekolah::query()
            ->where('dudi_id', $dudi->id)
            ->where('sekolah_id', $dudiCancellationRequest->sekolah_id)
            ->where('status', 'aktif')
            ->exists(), 404);

        $data = $request->validate([
            'response' => ['required', Rule::in(['dikonfirmasi', 'ditolak'])],
        ]);

        DB::transaction(function () use ($data, $dudiCancellationRequest, $request, $dudi): void {
            $lockedRequest = DudiCancellationRequest::query()
                ->lockForUpdate()
                ->findOrFail($dudiCancellationRequest->id);
            abort_unless((int) $lockedRequest->dudi_id === (int) $dudi->id, 403);
            abort_unless($lockedRequest->status === 'menunggu', 409);

            if ($data['response'] === 'dikonfirmasi') {
                $lockedDudi = Dudi::query()->lockForUpdate()->findOrFail($lockedRequest->dudi_id);
                abort_unless($lockedDudi->aktif, 403);
                abort_unless(Sekolah::query()->whereKey($lockedRequest->sekolah_id)->where('aktif', true)->exists(), 404);
                abort_unless(DudiSekolah::query()
                    ->where('dudi_id', $lockedDudi->id)
                    ->where('sekolah_id', $lockedRequest->sekolah_id)
                    ->where('status', 'aktif')
                    ->exists(), 404);

                $activePeriod = PeriodePkl::query()
                    ->whereIn('status', ['berjalan', 'pengajuan'])
                    ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")
                    ->latest('tanggal_mulai')
                    ->first();

                if ($activePeriod !== null && $lockedDudi->penempatans()
                    ->forDudi($lockedDudi->id)
                    ->where('sekolah_id', $lockedRequest->sekolah_id)
                    ->where('periode_pkl_id', $activePeriod->id)
                    ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui'])
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'cancellation' => 'Pembatalan belum dapat dikonfirmasi karena masih ada penempatan siswa aktif. Hubungi admin/tata usaha untuk menyelesaikannya terlebih dahulu.',
                    ]);
                }

                DudiSekolah::query()
                    ->where('dudi_id', $lockedDudi->id)
                    ->where('sekolah_id', $lockedRequest->sekolah_id)
                    ->where('status', 'aktif')
                    ->update(['status' => 'dibatalkan']);
            }

            $lockedRequest->update([
                'status' => $data['response'],
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
            ]);
        });

        return to_route('dudi.dashboard')->with('status', $data['response'] === 'dikonfirmasi'
            ? 'Kemitraan untuk sekolah tersebut dibatalkan. Akun DUDI dan kemitraan sekolah lain tetap aktif.'
            : 'Permintaan pembatalan ditolak. Kemitraan tetap aktif.');
    }

    public function penempatan(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $partnerSchools = $this->partnerSchools($dudi);
        $selectedSchoolId = $this->selectedPartnerSchoolId($request, $partnerSchools);
        $placementStatuses = ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui', 'ditolak'];
        $penempatans = $dudi->penempatans()
            ->forDudi($dudi->id)
            ->whereIn('status', $placementStatuses)
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->with(['siswa.user', 'sekolah:id,nama_sekolah'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dudi.penempatan', compact('dudi', 'penempatans', 'partnerSchools', 'selectedSchoolId'));
    }

    public function acceptPlacement(Request $request, Penempatan $penempatan): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);

        abort_unless((int) $penempatan->dudi_id === (int) $dudi->id, 403);
        abort_unless($penempatan->status === 'menunggu_dudi', 409);

        DB::transaction(function () use ($penempatan, $dudi): void {
            $lockedPlacement = Penempatan::query()->forDudi($dudi->id)->lockForUpdate()->findOrFail($penempatan->id);
            abort_unless($lockedPlacement->status === 'menunggu_dudi', 409);
            $lockedPlacement->update([
                'status' => 'menunggu_persetujuan',
                'dudi_dikonfirmasi_pada' => now(),
                'catatan_penolakan' => null,
            ]);
        });

        return back()->with('status', 'Penempatan siswa diterima dan diteruskan ke Kepala Sekolah.');
    }

    public function rejectPlacement(Request $request, Penempatan $penempatan): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);

        abort_unless((int) $penempatan->dudi_id === (int) $dudi->id, 403);
        abort_unless($penempatan->status === 'menunggu_dudi', 409);

        $data = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'catatan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'catatan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($penempatan, $data, $dudi): void {
            $lockedPlacement = Penempatan::query()->forDudi($dudi->id)->lockForUpdate()->findOrFail($penempatan->id);
            abort_unless($lockedPlacement->status === 'menunggu_dudi', 409);
            $lockedPlacement->update([
                'status' => 'ditolak',
                'dudi_dikonfirmasi_pada' => now(),
                'catatan_penolakan' => $data['catatan_penolakan'],
            ]);
        });

        return back()->with('status', 'Penempatan ditolak. Siswa kini dapat diajukan ke mitra lain.');
    }

    public function logbook(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $filters = $request->validate([
            'urutan' => ['nullable', Rule::in(['terlama', 'terbaru'])],
        ]);
        $sortDirection = ($filters['urutan'] ?? 'terbaru') === 'terlama' ? 'asc' : 'desc';
        $status = $request->query('status', 'Pending');
        $partnerSchools = $this->partnerSchools($dudi);
        $selectedSchoolId = $this->selectedPartnerSchoolId($request, $partnerSchools);
        $logbooks = Jurnal::query()
            ->forDudi($dudi->id)
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('jurnals.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('jurnals.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
            ->where('is_draft', false)
            ->when(in_array($status, ['Pending', 'Disetujui', 'Ditolak'], true), fn ($query) => $query->where('status', $status))
            ->with(['siswa.user', 'sekolah:id,nama_sekolah'])
            ->orderBy('created_at', $sortDirection)
            ->orderBy('id', $sortDirection)
            ->paginate(10)
            ->withQueryString();

        return view('dudi.logbook', compact('dudi', 'logbooks', 'status', 'sortDirection', 'partnerSchools', 'selectedSchoolId'));
    }

    public function fotoLogbook(Request $request, Jurnal $jurnal): BinaryFileResponse
    {
        $dudi = $this->dudiOrFail($request);
        abort_unless($this->journalBelongsToDudi($dudi, $jurnal), 403);
        abort_unless($jurnal->foto !== null, 404);

        $disk = str_starts_with($jurnal->foto, 'logbook/') ? 'public' : 'local';
        abort_unless(Storage::disk($disk)->exists($jurnal->foto), 404);

        $path = Storage::disk($disk)->path($jurnal->foto);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Disposition' => 'inline']);
    }

    public function kehadiran(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'siswa_id' => ['nullable', 'integer', 'exists:siswas,id'],
            'sekolah_id' => ['nullable', 'integer'],
        ]);
        $partnerSchools = $this->partnerSchools($dudi);
        $selectedSchoolId = $this->selectedPartnerSchoolId($request, $partnerSchools);

        if (isset($filters['siswa_id']) && ! $this->studentHasApprovedPlacement($dudi, (int) $filters['siswa_id'], null, $selectedSchoolId)) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa tidak memiliki penempatan yang disetujui di mitra Anda.',
            ]);
        }

        $siswas = $this->assignedStudents($dudi, null, $selectedSchoolId)->with(['user', 'sekolah:id,nama_sekolah'])->orderBy('nama')->get();
        $assignedAttendance = Absensi::query()
            ->forDudi($dudi->id)
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->whereHas('siswa.penempatans', fn ($query) => $query
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('absensis.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('absensis.tanggal', '<=', 'periode_pkl.tanggal_selesai')));
        $attendanceRecords = (clone $assignedAttendance)
            ->when($filters['tanggal'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', $tanggal))
            ->when($filters['siswa_id'] ?? null, fn ($query, $siswaId) => $query->where('siswa_id', $siswaId))
            ->with(['siswa:id,nama,nis,kelas,jurusan', 'sekolah:id,nama_sekolah'])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->paginate(20)
            ->withQueryString();

        $this->markDudiMenuItemsAsRead(
            $request->user()->id,
            'kehadiran',
            $assignedAttendance
        );

        return view('dudi.kehadiran', compact('dudi', 'siswas', 'attendanceRecords', 'filters', 'partnerSchools', 'selectedSchoolId'));
    }

    public function feedback(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $partnerSchools = $this->partnerSchools($dudi);
        $selectedSchoolId = $this->selectedPartnerSchoolId($request, $partnerSchools);
        $feedbacks = $dudi->feedback()
            ->whereIn('sekolah_id', $partnerSchools->modelKeys())
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->where(fn ($query) => $query->whereNull('penempatan_id')->orWhereHas('penempatan', fn ($placement) => $placement
                ->forDudi($dudi->id)
                ->whereColumn('penempatans.sekolah_id', 'dudi_feedback.sekolah_id')))
            ->with(['siswa.user', 'sekolah:id,nama_sekolah'])
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $siswas = $this->assignedStudents($dudi, null, $selectedSchoolId)->with(['user', 'sekolah:id,nama_sekolah'])->orderBy('nama')->get();

        return view('dudi.feedback', compact('dudi', 'feedbacks', 'siswas', 'partnerSchools', 'selectedSchoolId'));
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $partnerSchools = $this->partnerSchools($dudi);
        $isSchoolFeedback = $request->input('kategori') === 'Masukan untuk sekolah';
        $data = $request->validate([
            'penempatan_id' => [
                'nullable',
                Rule::prohibitedIf($isSchoolFeedback),
                'integer',
                Rule::exists('penempatans', 'id')->where('dudi_id', $dudi->id)->where('status', 'disetujui'),
            ],
            'siswa_id' => [
                Rule::requiredIf(fn (): bool => $request->input('kategori') !== 'Masukan untuk sekolah'),
                'nullable',
                'integer',
            ],
            'sekolah_id' => [
                Rule::requiredIf($isSchoolFeedback),
                $isSchoolFeedback ? 'required' : 'prohibited',
                'integer',
                Rule::in($partnerSchools->modelKeys()),
            ],
            'kategori' => ['required', Rule::in(['Apresiasi', 'Saran perbaikan', 'Pelanggaran', 'Masukan untuk sekolah'])],
            'tingkat' => [
                Rule::requiredIf(fn (): bool => $request->input('kategori') === 'Pelanggaran'),
                'nullable',
                Rule::in(['ringan', 'sedang', 'berat']),
            ],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'tingkat.required' => 'Tingkat pelanggaran wajib dipilih.',
        ]);
        if (isset($data['siswa_id']) && ! $this->studentHasApprovedPlacement($dudi, (int) $data['siswa_id'])) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa tidak memiliki penempatan yang disetujui di mitra Anda.',
            ]);
        }

        if (isset($data['penempatan_id']) && isset($data['siswa_id'])) {
            $placementMatchesStudent = Penempatan::query()
                ->forDudi($dudi->id)
                ->whereKey($data['penempatan_id'])
                ->where('siswa_id', $data['siswa_id'])
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->exists();

            if (! $placementMatchesStudent) {
                throw ValidationException::withMessages([
                    'penempatan_id' => 'Penempatan yang dipilih tidak sesuai dengan siswa.',
                ]);
            }
        }

        $penempatan = isset($data['penempatan_id'])
            ? Penempatan::query()->forDudi($dudi->id)->findOrFail($data['penempatan_id'])
            : null;
        if ($penempatan === null && isset($data['siswa_id'])) {
            $penempatan = $dudi->penempatans()
                ->forDudi($dudi->id)
                ->where('siswa_id', $data['siswa_id'])
                ->where('status', 'disetujui')
                ->latest('id')
                ->firstOrFail();
        }
        $schoolId = $isSchoolFeedback ? (int) $data['sekolah_id'] : (int) $penempatan->sekolah_id;

        $dudi->feedback()->create([
            'sekolah_id' => $schoolId,
            'penempatan_id' => $penempatan?->id,
            'siswa_id' => $data['kategori'] === 'Masukan untuk sekolah' ? null : $data['siswa_id'],
            'ditulis_oleh' => $request->user()->id,
            'kategori' => $data['kategori'],
            'tingkat' => $data['kategori'] === 'Pelanggaran' ? $data['tingkat'] : null,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'],
            'status' => 'baru',
        ]);

        return to_route('dudi.feedback')->with('status', 'Umpan balik berhasil disimpan.');
    }

    public function penilaian(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $partnerSchools = $this->partnerSchools($dudi);
        $selectedSchoolId = $this->selectedPartnerSchoolId($request, $partnerSchools);
        $assessmentSchools = $selectedSchoolId === null
            ? $partnerSchools
            : $partnerSchools->where('id', $selectedSchoolId)->values();
        $periodIdsBySchool = $assessmentSchools->mapWithKeys(fn (Sekolah $school): array => [
            (int) $school->id => $this->defaultPeriod($dudi, (int) $school->id)?->id,
        ])->filter(fn (?int $periodId): bool => $periodId !== null)->all();
        $selectedPeriod = $selectedSchoolId === null ? null : $this->defaultPeriod($dudi, $selectedSchoolId);
        $siswas = $this->assignedStudents($dudi, null, $selectedSchoolId, $periodIdsBySchool)
            ->with([
                'user',
                'sekolah:id,nama_sekolah',
                'penempatans' => function ($query) use ($dudi, $periodIdsBySchool, $selectedSchoolId): void {
                    $query->forDudi($dudi->id)->where('dudi_id', $dudi->id)->where('status', 'disetujui')
                        ->when($selectedSchoolId !== null, fn ($placementQuery) => $placementQuery->where('sekolah_id', $selectedSchoolId));
                    $this->constrainSchoolPeriods($query, $periodIdsBySchool, 'penempatans');
                    $query->with('periodePkl:id,sekolah_id,nilai_dirilis_at');
                },
                'penilaians' => function ($query) use ($partnerSchools, $periodIdsBySchool): void {
                    $query->where('penilai', 'Industri')->whereIn('sekolah_id', $partnerSchools->modelKeys());
                    $this->constrainSchoolPeriods($query, $periodIdsBySchool, 'penilaians');
                },
            ])
            ->orderBy('nama')->paginate(15);
        $unassessedPlacements = $this->constrainSchoolPeriods(Penempatan::query()
            ->forDudi($dudi->id)
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui'), $periodIdsBySchool, 'penempatans')
            ->whereNotExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('penilaians')
                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                ->whereColumn('penilaians.sekolah_id', 'penempatans.sekolah_id')
                ->where('penilaians.penilai', 'Industri'));
        $this->markDudiMenuItemsAsRead($request->user()->id, 'penilaian', $unassessedPlacements);
        $rubrikPenilaian = RubrikPenilaian::query()
            ->whereIn('sekolah_id', $partnerSchools->modelKeys())
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId))
            ->orderBy('nilai_min')
            ->get()
            ->groupBy('sekolah_id')
            ->map(fn ($rubrik) => $rubrik->groupBy('komponen'));

        return view('dudi.penilaian', [
            'dudi' => $dudi,
            'periodePkl' => $selectedPeriod,
            'siswas' => $siswas,
            'komponenRubrik' => RubrikPenilaian::COMPONENTS,
            'rubrikPenilaian' => $rubrikPenilaian,
            'partnerSchools' => $partnerSchools,
            'selectedSchoolId' => $selectedSchoolId,
        ]);
    }

    public function pengaturan(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $partnerSchools = $this->partnerSchools($dudi);
        $selectedSchoolId = $this->selectedPartnerSchoolId($request, $partnerSchools);
        $officeLocation = DB::table('dudi_locations')
            ->where('dudi_id', $dudi->id)
            ->first();
        $radiusMeters = self::GEOFENCE_RADIUS_METERS;
        $user = $request->user();

        return view('dudi.pengaturan', compact(
            'dudi',
            'officeLocation',
            'radiusMeters',
            'partnerSchools',
            'selectedSchoolId',
            'user'
        ));
    }

    public function updateOfficeLocation(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $location = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'source' => ['required', Rule::in(['gps', 'google_maps'])],
            'accuracy_meters' => [Rule::requiredIf($request->input('source') === 'gps'), 'nullable', 'numeric', 'min:0', 'max:5'],
        ]);
        $now = now();

        DB::table('dudi_locations')->updateOrInsert(
            ['dudi_id' => $dudi->id],
            [
                'latitude' => $location['latitude'],
                'longitude' => $location['longitude'],
                'accuracy_meters' => $location['accuracy_meters'] ?? null,
                'captured_by' => $request->user()->id,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return to_route('dudi.pengaturan')->with('status', 'Titik kantor DUDI berhasil disimpan untuk radar jurnal siswa.');
    }

    public function updatePengaturan(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:'.self::GEOFENCE_RADIUS_METERS],
        ]);

        $radiusMeters = (int) ($data['radius_meters'] ?? self::GEOFENCE_RADIUS_METERS);

        DB::table('dudi_locations')->updateOrInsert(
            ['dudi_id' => $dudi->id],
            [
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'radius_meters' => $radiusMeters,
                'updated_at' => now(),
            ]
        );

        return back()->with('status', 'Titik koordinat lokasi kantor DUDI berhasil disimpan.');
    }
}
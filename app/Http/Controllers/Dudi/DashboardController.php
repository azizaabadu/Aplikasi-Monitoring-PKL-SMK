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
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\RubrikPenilaian;
use App\Models\Sekolah;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    private const GEOFENCE_RADIUS_METERS = 100;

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
        $siswas = $this->assignedStudents($dudi, $periodId, $selectedSchoolId, $selectedSchoolId === null ? $periodIdsBySchool : null)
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
                ->where('penilaians.penilai', 'Industri')
                ->where(fn ($assessmentQuery) => $assessmentQuery
                    ->where('penilaians.dudi_id', $dudi->id)
                    ->orWhereNull('penilaians.dudi_id')))
            ->distinct()
            ->count('siswa_id');
        $unassessedCount = max(0, $siswas->count() - $assessedCount);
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
            'unassessedCount',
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

    public function processPlacement(Request $request, Penempatan $penempatan): View
    {
        $dudi = $this->dudiOrFail($request);
        $penempatan = $this->activePartnershipPlacement($dudi, $penempatan);
        $needsScheduleBackfill = $penempatan->status === 'disetujui'
            && (empty($penempatan->hari_kerja) || $penempatan->jam_masuk === null || $penempatan->jam_pulang === null);
        abort_unless($penempatan->status === 'menunggu_dudi' || $needsScheduleBackfill, 409);

        $penempatan->load(['siswa', 'periodePkl']);

        return view('dudi.penempatan-proses', compact('dudi', 'penempatan', 'needsScheduleBackfill'));
    }

    public function acceptPlacement(Request $request, Penempatan $penempatan): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);

        abort_unless((int) $penempatan->dudi_id === (int) $dudi->id, 403);
        $penempatan = $this->activePartnershipPlacement($dudi, $penempatan);
        $needsScheduleBackfill = $penempatan->status === 'disetujui'
            && (empty($penempatan->hari_kerja) || $penempatan->jam_masuk === null || $penempatan->jam_pulang === null);
        abort_unless($penempatan->status === 'menunggu_dudi' || $needsScheduleBackfill, 409);

        $data = $request->validate([
            'hari_kerja' => ['required', 'array', 'min:1'],
            'hari_kerja.*' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5]), 'distinct'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'catatan_kerja' => ['nullable', 'string', 'max:2000'],
        ], [
            'hari_kerja.required' => 'Pilih minimal satu hari kerja.',
            'hari_kerja.min' => 'Pilih minimal satu hari kerja.',
            'jam_pulang.after' => 'Jam pulang harus setelah jam masuk.',
        ]);

        $isPendingAcceptance = false;
        DB::transaction(function () use ($penempatan, $dudi, $data, &$isPendingAcceptance): void {
            $lockedPlacement = Penempatan::query()->forDudi($dudi->id)->lockForUpdate()->findOrFail($penempatan->id);
            $needsScheduleBackfill = $lockedPlacement->status === 'disetujui'
                && (empty($lockedPlacement->hari_kerja) || $lockedPlacement->jam_masuk === null || $lockedPlacement->jam_pulang === null);
            abort_unless($lockedPlacement->status === 'menunggu_dudi' || $needsScheduleBackfill, 409);

            $updates = [
                'hari_kerja' => array_map('intval', $data['hari_kerja']),
                'jam_masuk' => $data['jam_masuk'],
                'jam_pulang' => $data['jam_pulang'],
                'catatan_kerja' => $data['catatan_kerja'] ?? null,
            ];

            if ($lockedPlacement->status === 'menunggu_dudi') {
                $isPendingAcceptance = true;
                $updates['status'] = 'menunggu_persetujuan';
                $updates['dudi_dikonfirmasi_pada'] = now();
                $updates['catatan_penolakan'] = null;
            }

            $lockedPlacement->update($updates);
        });

        $message = $isPendingAcceptance
            ? 'Jadwal kerja tersimpan. Penempatan diteruskan ke Kepala Sekolah untuk persetujuan akhir.'
            : 'Jadwal kerja penempatan yang sudah disetujui berhasil dilengkapi.';

        return to_route('dudi.penempatan')->with('status', $message);
    }

    public function rejectPlacement(Request $request, Penempatan $penempatan): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);

        abort_unless((int) $penempatan->dudi_id === (int) $dudi->id, 403);
        $penempatan = $this->activePartnershipPlacement($dudi, $penempatan);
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
            $lockedPlacement->siswa()->update(['dudi_id' => null]);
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

    public function fotoKehadiran(Request $request, Absensi $absensi): BinaryFileResponse
    {
        $dudi = $this->dudiOrFail($request);
        abort_unless($this->studentHasApprovedPlacement($dudi, (int) $absensi->siswa_id), 403);
        abort_unless($absensi->foto_selifie !== null, 404);

        foreach (['local', 'public'] as $diskName) {
            if (Storage::disk($diskName)->exists($absensi->foto_selifie)) {
                $path = Storage::disk($diskName)->path($absensi->foto_selifie);

                abort_unless(is_file($path), 404);

                return response()->file($path, ['Content-Disposition' => 'inline']);
            }
        }

        abort(404);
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
            ->with([
                'siswa:id,nama,nis,kelas,jurusan',
                'siswa.penempatans' => fn ($query) => $query
                    ->where('dudi_id', $dudi->id)
                    ->where('status', 'disetujui')
                    ->with('periodePkl'),
                'sekolah:id,nama_sekolah',
            ])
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
                    $this->constrainSchoolPeriods($query->getQuery(), $periodIdsBySchool, 'penempatans');
                    $query->with('periodePkl:id,sekolah_id,nilai_dirilis_at');
                },
                'penilaians' => function ($query) use ($dudi, $partnerSchools, $periodIdsBySchool): void {
                    $query->where('penilai', 'Industri')
                        ->where(fn ($assessmentQuery) => $assessmentQuery
                            ->where('dudi_id', $dudi->id)
                            ->orWhereNull('dudi_id'))
                        ->whereIn('sekolah_id', $partnerSchools->modelKeys());
                    $this->constrainSchoolPeriods($query->getQuery(), $periodIdsBySchool, 'penilaians');
                },
            ])
            ->orderBy('nama')->paginate(15)->withQueryString();
        $filteredPlacements = $this->constrainSchoolPeriods(Penempatan::query()
            ->forDudi($dudi->id)
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui')
            ->when($selectedSchoolId !== null, fn ($query) => $query->where('sekolah_id', $selectedSchoolId)), $periodIdsBySchool, 'penempatans');
        $unassessedPlacements = (clone $filteredPlacements)
            ->whereNotExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('penilaians')
                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                ->whereColumn('penilaians.sekolah_id', 'penempatans.sekolah_id')
                ->where('penilaians.penilai', 'Industri')
                ->where(fn ($assessmentQuery) => $assessmentQuery
                    ->where('penilaians.dudi_id', $dudi->id)
                    ->orWhereNull('penilaians.dudi_id')));
        $assessedCount = (clone $filteredPlacements)
            ->whereExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('penilaians')
                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                ->whereColumn('penilaians.sekolah_id', 'penempatans.sekolah_id')
                ->where('penilaians.penilai', 'Industri')
                ->where(fn ($assessmentQuery) => $assessmentQuery
                    ->where('penilaians.dudi_id', $dudi->id)
                    ->orWhereNull('penilaians.dudi_id')))
            ->distinct()
            ->count('siswa_id');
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
            'assessedCount' => $assessedCount,
            'komponenRubrik' => RubrikPenilaian::COMPONENTS,
            'rubrikPenilaian' => $rubrikPenilaian,
            'partnerSchools' => $partnerSchools,
            'selectedSchoolId' => $selectedSchoolId,
        ]);
    }

    public function pengaturan(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $officeLocation = DB::table('dudi_locations')->where('dudi_id', $dudi->id)->first();
        $profileHistories = $dudi->profileHistories()
            ->with('user:id,name')
            ->latest()
            ->paginate(10);
        $user = $request->user();
        $radiusMeters = self::GEOFENCE_RADIUS_METERS;

        $radiusMeters = self::GEOFENCE_RADIUS_METERS;

        return view('dudi.pengaturan', compact('dudi', 'officeLocation', 'profileHistories', 'user', 'radiusMeters'));
    }

    public function updateOfficeLocation(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $location = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'source' => ['required', Rule::in(['gps', 'google_maps'])],
            'accuracy_meters' => [Rule::requiredIf($request->input('source') === 'gps'), 'nullable', 'numeric', 'min:0', 'max:'.self::GEOFENCE_RADIUS_METERS],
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
        $this->dudiOrFail($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $request->user()->update(['name' => $data['name']]);

        return to_route('dudi.pengaturan')->with('status', 'Nama akun diperbarui. Perubahan profil perusahaan dikelola admin sekolah pembuat.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return to_route('dudi.pengaturan')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function storePenilaian(Request $request, Siswa $siswa): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        if (! $this->studentHasApprovedPlacement($dudi, (int) $siswa->id)) {
            abort(403, 'Akses ditolak! Anda hanya dapat menilai siswa yang magang di mitra Anda.');
        }

        $requestedPeriodId = $request->integer('periode_pkl_id');
        $selectedPeriod = $requestedPeriodId
            ? PeriodePkl::query()
                ->whereKey($requestedPeriodId)
                ->where('sekolah_id', $siswa->sekolah_id)
                ->first()
            : $this->defaultPeriod($dudi, (int) $siswa->sekolah_id);
        if (! $selectedPeriod) {
            abort(409, 'Belum ada penempatan yang dapat dinilai.');
        }

        if (! $this->studentHasApprovedPlacement($dudi, (int) $siswa->id, $selectedPeriod->id)) {
            abort(403, 'Akses ditolak! Anda hanya dapat menilai siswa yang magang di mitra Anda.');
        }
        $placement = $dudi->penempatans()
            ->with('periodePkl:id,nilai_dirilis_at')
            ->where('siswa_id', $siswa->id)
            ->where('periode_pkl_id', $selectedPeriod->id)
            ->where('status', 'disetujui')
            ->firstOrFail();
        $data = $request->validate([
            'nilai_teknis' => ['required', 'numeric', 'between:0,100'],
            'nilai_non_teknis' => ['required', 'numeric', 'between:0,100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'nilai_teknis.required' => 'Nilai kompetensi teknis wajib diisi.',
            'nilai_non_teknis.required' => 'Nilai sikap/etika kerja wajib diisi.',
        ]);

        DB::transaction(function () use ($placement, $selectedPeriod, $siswa, $data, $dudi, $request): void {
            $period = PeriodePkl::query()->where('sekolah_id', $placement->sekolah_id)->lockForUpdate()->findOrFail($selectedPeriod->id);
            $lockedPlacement = Penempatan::query()->forDudi($dudi->id)->where('sekolah_id', $placement->sekolah_id)
                ->lockForUpdate()->findOrFail($placement->id);
            abort_unless($lockedPlacement->dudi_id === $dudi->id && $lockedPlacement->status === 'disetujui', 403);
            abort_if($lockedPlacement->nilai_terkunci_at !== null || $period->nilai_dirilis_at !== null, 409, 'Nilai sudah dikunci atau dirilis dan tidak dapat diubah.');

            $previousAssessment = Penilaian::withoutGlobalScope('sekolah')
                ->where('sekolah_id', $placement->sekolah_id)
                ->where('siswa_id', $siswa->id)
                ->where('penilai', 'Industri')
                ->where('periode_pkl_id', $period->id)
                ->where(fn ($query) => $query->where('dudi_id', $dudi->id)->orWhereNull('dudi_id'))
                ->orderByRaw('CASE WHEN dudi_id IS NULL THEN 1 ELSE 0 END')
                ->first();
            $values = [
                'sekolah_id' => $placement->sekolah_id,
                'dudi_id' => $dudi->id,
                'nilai_teknis' => (int) round($data['nilai_teknis']),
                'nilai_non_teknis' => (int) round($data['nilai_non_teknis']),
                'catatan' => $data['catatan'] ?? null,
            ];
            $assessment = $previousAssessment
                ? tap($previousAssessment)->update($values)
                : Penilaian::withoutGlobalScope('sekolah')->create([
                    ...$values,
                    'siswa_id' => $siswa->id,
                    'penilai' => 'Industri',
                    'periode_pkl_id' => $period->id,
                ]);
            $auditRecord = [
                'periode_pkl_id' => $period->id,
                'siswa_id' => $siswa->id,
                'user_id' => $request->user()->id,
                'aksi' => $previousAssessment ? 'nilai_dudi_diperbarui' : 'nilai_dudi_dimasukkan',
                'alasan' => null,
                'perubahan' => json_encode([
                    'sebelum' => $previousAssessment?->only(['nilai_teknis', 'nilai_non_teknis', 'catatan']),
                    'sesudah' => $assessment->only(['nilai_teknis', 'nilai_non_teknis', 'catatan']),
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('audit_nilai_pkl', 'sekolah_id')) {
                $auditRecord['sekolah_id'] = $placement->sekolah_id;
            }

            DB::table('audit_nilai_pkl')->insert($auditRecord);
        });

        return back()->with('status', 'Penilaian lapangan untuk siswa '.$siswa->nama.' berhasil disimpan.');
    }

    public function approveLogbook(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $jurnal = Jurnal::query()->forDudi($dudi->id)->with('siswa')->findOrFail($jurnal->id);

        if (! $jurnal->siswa || ! $this->journalBelongsToDudi($dudi, $jurnal)) {
            abort(403, 'Akses ditolak! Anda hanya berhak mengesahkan logbook siswa magang di mitra perusahaan Anda.');
        }

        abort_unless($jurnal->status === 'Pending' && ! $jurnal->is_draft, 409);

        $catatan = $request->filled('catatan')
            ? $request->input('catatan')
            : ($request->filled('catatan_pembimbing') ? $request->input('catatan_pembimbing') : null);

        $lockedJournal = Jurnal::query()->forDudi($dudi->id)->lockForUpdate()->findOrFail($jurnal->id);
        abort_unless($lockedJournal->status === 'Pending' && ! $lockedJournal->is_draft, 409);
        $lockedJournal->update([
            'status' => 'Disetujui',
            'catatan_pembimbing' => $catatan,
        ]);

        return back()->with('status', 'Logbook atas nama '.$jurnal->siswa->nama.' berhasil disahkan.');
    }

    public function requestLogbookRevision(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $jurnal = Jurnal::query()->forDudi($dudi->id)->with('siswa')->findOrFail($jurnal->id);

        if (! $jurnal->siswa || ! $this->journalBelongsToDudi($dudi, $jurnal)) {
            abort(403, 'Akses ditolak! Anda hanya berhak memeriksa logbook siswa magang di mitra perusahaan Anda.');
        }

        abort_unless($jurnal->status === 'Pending' && ! $jurnal->is_draft, 409);

        $data = $request->validate([
            'catatan' => ['required_without:catatan_pembimbing', 'nullable', 'string', 'min:5', 'max:2000'],
            'catatan_pembimbing' => ['required_without:catatan', 'nullable', 'string', 'min:5', 'max:2000'],
        ], [
            'catatan.required_without' => 'Catatan revisi wajib diisi agar siswa mengetahui bagian yang perlu diperbaiki.',
            'catatan_pembimbing.required_without' => 'Catatan revisi wajib diisi agar siswa mengetahui bagian yang perlu diperbaiki.',
            'catatan.min' => 'Catatan revisi minimal 5 karakter.',
            'catatan_pembimbing.min' => 'Catatan revisi minimal 5 karakter.',
        ]);

        $catatan = $data['catatan'] ?? $data['catatan_pembimbing'];

        $lockedJournal = Jurnal::query()->forDudi($dudi->id)->lockForUpdate()->findOrFail($jurnal->id);
        abort_unless($lockedJournal->status === 'Pending' && ! $lockedJournal->is_draft, 409);
        $lockedJournal->update([
            'status' => 'Ditolak',
            'catatan_pembimbing' => $catatan,
        ]);

        return back()->with('status', 'Catatan revisi logbook berhasil dikirim ke siswa.');
    }

    public function rejectLogbook(Request $request, Jurnal $jurnal): RedirectResponse
    {
        return $this->requestLogbookRevision($request, $jurnal);
    }

    private function dudiOrFail(Request $request): Dudi
    {
        $dudi = $request->user()->dudiProfiles()->where('dudis.aktif', true)->first();

        if (! $request->user()->aktif || ! $dudi) {
            abort(403, 'Profil mitra DUDI tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        return $dudi;
    }

    private function activePartnershipPlacement(Dudi $dudi, Penempatan $penempatan): Penempatan
    {
        return Penempatan::query()
            ->forDudi($dudi->id)
            ->findOrFail($penempatan->id);
    }

    private function assignedStudents(Dudi $dudi, ?int $periodId = null, ?int $schoolId = null, ?array $periodIdsBySchool = null): Builder
    {
        return Siswa::query()
            ->whereHas('sekolah', fn ($query) => $query->where('aktif', true))
            ->whereHas('penempatans', fn ($query) => $query
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->whereColumn('penempatans.sekolah_id', 'siswas.sekolah_id')
                ->when($schoolId !== null, fn ($placementQuery) => $placementQuery->where('sekolah_id', $schoolId))
                ->when($periodId, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodId))
                ->when($periodIdsBySchool !== null, fn ($placementQuery) => $this->constrainSchoolPeriods($placementQuery, $periodIdsBySchool, 'penempatans')));
    }

    /** @param array<int, int> $periodIdsBySchool */
    private function constrainSchoolPeriods(Builder $query, array $periodIdsBySchool, string $table): Builder
    {
        if ($periodIdsBySchool === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $periodQuery) use ($periodIdsBySchool, $table): void {
            foreach ($periodIdsBySchool as $schoolId => $periodId) {
                $periodQuery->orWhere(fn (Builder $schoolPeriodQuery) => $schoolPeriodQuery
                    ->where($table.'.sekolah_id', $schoolId)
                    ->where($table.'.periode_pkl_id', $periodId));
            }
        });
    }

    /** @return EloquentCollection<int, Sekolah> */
    private function partnerSchools(Dudi $dudi): EloquentCollection
    {
        return Sekolah::query()
            ->where('aktif', true)
            ->whereHas('dudiSekolahs', fn ($query) => $query
                ->where('dudi_id', $dudi->id)
                ->where('status', 'aktif'))
            ->orderBy('nama_sekolah')
            ->get(['id', 'nama_sekolah']);
    }

    /** @param EloquentCollection<int, Sekolah> $partnerSchools */
    private function selectedPartnerSchoolId(Request $request, EloquentCollection $partnerSchools): ?int
    {
        $filters = $request->validate(['sekolah_id' => ['nullable', 'integer']]);
        $schoolId = isset($filters['sekolah_id']) ? (int) $filters['sekolah_id'] : null;

        if ($schoolId !== null && ! $partnerSchools->contains('id', $schoolId)) {
            throw ValidationException::withMessages([
                'sekolah_id' => 'Pilih sekolah mitra yang masih aktif.',
            ]);
        }

        return $schoolId;
    }

    private function markDudiMenuItemsAsRead(int $userId, string $menu, Builder $items): void
    {
        $readItemIds = DB::table('dudi_menu_dibaca')
            ->where('user_id', $userId)
            ->where('menu', $menu)
            ->select('item_id');
        $readAt = now();

        $items
            ->whereNotIn('id', $readItemIds)
            ->select('id')
            ->chunkById(500, function (EloquentCollection $records) use ($userId, $menu, $readAt): void {
                DB::table('dudi_menu_dibaca')->upsert(
                    $records->map(fn (Model $record): array => [
                        'user_id' => $userId,
                        'menu' => $menu,
                        'item_id' => $record->id,
                        'dibaca_pada' => $readAt,
                    ])->all(),
                    ['user_id', 'menu', 'item_id'],
                    ['dibaca_pada']
                );
            });
    }

    private function studentHasApprovedPlacement(Dudi $dudi, int $siswaId, ?int $periodId = null, ?int $schoolId = null): bool
    {
        return Siswa::query()
            ->whereKey($siswaId)
            ->whereHas('sekolah', fn ($query) => $query->where('aktif', true))
            ->whereHas('penempatans', fn ($query) => $query
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->whereColumn('penempatans.sekolah_id', 'siswas.sekolah_id')
                ->when($schoolId !== null, fn ($placementQuery) => $placementQuery->where('sekolah_id', $schoolId))
                ->when($periodId, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodId)))
            ->exists();
    }

    private function defaultPeriod(Dudi $dudi, ?int $schoolId = null): ?PeriodePkl
    {
        $periods = PeriodePkl::query()
            ->whereHas('penempatans', fn ($query) => $query
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->when($schoolId !== null, fn ($placementQuery) => $placementQuery->where('sekolah_id', $schoolId)))
            ->orderByDesc('tanggal_mulai')
            ->get(['id', 'status', 'tanggal_mulai']);

        return $periods->firstWhere('status', 'berjalan') ?? $periods->first();
    }

    private function journalBelongsToDudi(Dudi $dudi, Jurnal $jurnal): bool
    {
        return Penempatan::query()
            ->forDudi($dudi->id)
            ->where('siswa_id', $jurnal->siswa_id)
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui')
            ->where('sekolah_id', $jurnal->sekolah_id)
            ->whereHas('periodePkl', fn ($query) => $query
                ->whereDate('tanggal_mulai', '<=', $jurnal->tanggal)
                ->whereDate('tanggal_selesai', '>=', $jurnal->tanggal))
            ->exists();
    }
}

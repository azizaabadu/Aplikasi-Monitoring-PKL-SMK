<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiCancellationRequest;
use App\Models\DudiPartnershipRequest;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\RubrikPenilaian;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        $dudi = $request->user()->dudiProfiles()
            ->where(function ($query): void {
                $query->where('dudis.aktif', true)
                    ->orWhereHas('partnershipRequests', fn ($partnershipQuery) => $partnershipQuery->where('status', 'menunggu'));
            })
            ->first();
        abort_unless($dudi, 403, 'Profil mitra DUDI tidak ditemukan atau belum terhubung dengan akun Anda.');
        $pendingPartnershipRequest = $dudi->partnershipRequests()
            ->where('status', 'menunggu')
            ->with('requester:id,name')
            ->latest('requested_at')
            ->first();
        $pendingCancellationRequest = $dudi->cancellationRequests()
            ->where('status', 'menunggu')
            ->with('requester:id,name')
            ->latest('requested_at')
            ->first();
        $selectedPeriod = $this->defaultPeriod($dudi);
        $periodId = $selectedPeriod?->id;
        $siswas = $this->assignedStudents($dudi, $periodId)->with('user')->orderBy('nama')->get();
        $pendingLogbooksQuery = Jurnal::query()
            ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('jurnals.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('jurnals.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
            ->where('is_draft', false)
            ->where('status', 'Pending')
            ->when($selectedPeriod?->tanggal_mulai, fn ($query, $startDate) => $query->whereDate('tanggal', '>=', $startDate))
            ->when($selectedPeriod?->tanggal_selesai, fn ($query, $endDate) => $query->whereDate('tanggal', '<=', $endDate));
        $logbooks = (clone $pendingLogbooksQuery)
            ->with('siswa.user')
            ->latest('tanggal')
            ->take(5)
            ->get();
        $pendingCount = $pendingLogbooksQuery->count();
        $assessedCount = Penempatan::query()
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui')
            ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
            ->whereExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('penilaians')
                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                ->where('penilaians.penilai', 'Industri'))
            ->distinct()
            ->count('siswa_id');
        $unassessedCount = max(0, $siswas->count() - $assessedCount);
        $attendanceRecords = Absensi::query()
            ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('absensis.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('absensis.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
            ->whereDate('tanggal', today())
            ->when($selectedPeriod?->tanggal_mulai, fn ($query, $startDate) => $query->whereDate('tanggal', '>=', $startDate))
            ->when($selectedPeriod?->tanggal_selesai, fn ($query, $endDate) => $query->whereDate('tanggal', '<=', $endDate))
            ->with('siswa:id,nama,kelas,jurusan')
            ->latest('jam_masuk')
            ->get();
        $attendanceToday = $attendanceRecords->where('status', 'Hadir')->count();
        $feedbackCount = $dudi->feedback()
            ->where('status', 'baru')
            ->when($periodId !== null, fn ($query) => $query->where(function ($feedbackQuery) use ($periodId): void {
                $feedbackQuery->whereHas('penempatan', fn ($placementQuery) => $placementQuery
                    ->where('periode_pkl_id', $periodId))
                    ->orWhereNull('penempatan_id');
            }))
            ->count();
        $pendingPlacements = $dudi->penempatans()
            ->where('status', 'menunggu_dudi')
            ->when($periodId !== null, fn ($query) => $query->where('periode_pkl_id', $periodId))
            ->with(['siswa:id,nama,nis,kelas,asal_sekolah', 'periodePkl:id,tahun_ajaran'])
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
            'pendingPartnershipRequest'
        ));
    }

    public function respondToPartnership(Request $request, DudiPartnershipRequest $dudiPartnershipRequest): RedirectResponse
    {
        $dudi = $request->user()->dudiProfiles()
            ->whereKey($dudiPartnershipRequest->dudi_id)
            ->whereHas('partnershipRequests', fn ($query) => $query
                ->whereKey($dudiPartnershipRequest->id)
                ->where('status', 'menunggu'))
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
            abort_unless($isLinkedAccount, 403);

            if ($data['response'] === 'dikonfirmasi') {
                $lockedDudi->update(['aktif' => true]);
            }

            $lockedRequest->update([
                'status' => $data['response'],
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
            ]);
        });

        if ($data['response'] === 'ditolak') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('status', 'Pengajuan kerja sama ditolak. Mitra tidak diaktifkan.');
        }

        return to_route('dudi.dashboard')->with('status', 'Pengajuan kerja sama diterima. Mitra sekarang aktif.');
    }

    public function respondToCancellation(Request $request, DudiCancellationRequest $dudiCancellationRequest): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        abort_unless((int) $dudiCancellationRequest->dudi_id === (int) $dudi->id, 403);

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

                $activePeriod = PeriodePkl::query()
                    ->whereIn('status', ['berjalan', 'pengajuan'])
                    ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")
                    ->latest('tanggal_mulai')
                    ->first();

                if ($activePeriod !== null && $lockedDudi->penempatans()
                    ->where('periode_pkl_id', $activePeriod->id)
                    ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui'])
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'cancellation' => 'Pembatalan belum dapat dikonfirmasi karena masih ada penempatan siswa aktif. Hubungi admin/tata usaha untuk menyelesaikannya terlebih dahulu.',
                    ]);
                }

                $lockedDudi->update(['aktif' => false]);
                $lockedDudi->user?->update(['aktif' => false]);
                $lockedDudi->users()->update(['aktif' => false]);
            }

            $lockedRequest->update([
                'status' => $data['response'],
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
            ]);

        });

        if ($data['response'] === 'dikonfirmasi') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('status', 'Pembatalan kerja sama dikonfirmasi. Akun mitra telah dinonaktifkan.');
        }

        return to_route('dudi.dashboard')->with('status', 'Permintaan pembatalan ditolak. Mitra tetap aktif.');
    }

    public function penempatan(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $filters = $request->validate([
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
        ]);
        $placementStatuses = ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui', 'ditolak'];
        $schoolOptions = Siswa::query()
            ->whereNotNull('asal_sekolah')
            ->where('asal_sekolah', '<>', '')
            ->whereHas('penempatans', fn ($query) => $query
                ->where('dudi_id', $dudi->id)
                ->whereIn('status', $placementStatuses))
            ->distinct()
            ->orderBy('asal_sekolah')
            ->pluck('asal_sekolah');
        $selectedSchool = $filters['asal_sekolah'] ?? null;
        $penempatans = $dudi->penempatans()
            ->whereIn('status', $placementStatuses)
            ->when($selectedSchool, fn ($query) => $query->whereHas('siswa', fn ($siswaQuery) => $siswaQuery
                ->where('asal_sekolah', $selectedSchool)))
            ->with(['siswa.user'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dudi.penempatan', compact('dudi', 'penempatans', 'schoolOptions', 'selectedSchool'));
    }

    public function processPlacement(Request $request, Penempatan $penempatan): View
    {
        $dudi = $this->dudiOrFail($request);

        abort_unless((int) $penempatan->dudi_id === (int) $dudi->id, 404);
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
        DB::transaction(function () use ($penempatan, $data, &$isPendingAcceptance): void {
            $lockedPlacement = Penempatan::query()->lockForUpdate()->findOrFail($penempatan->id);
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
        abort_unless($penempatan->status === 'menunggu_dudi', 409);

        $data = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'catatan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'catatan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($penempatan, $data): void {
            $lockedPlacement = Penempatan::query()->lockForUpdate()->findOrFail($penempatan->id);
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
        $logbooks = Jurnal::query()
            ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->whereHas('periodePkl', fn ($periodQuery) => $periodQuery
                    ->whereColumn('jurnals.tanggal', '>=', 'periode_pkl.tanggal_mulai')
                    ->whereColumn('jurnals.tanggal', '<=', 'periode_pkl.tanggal_selesai')))
            ->where('is_draft', false)
            ->when(in_array($status, ['Pending', 'Disetujui', 'Ditolak'], true), fn ($query) => $query->where('status', $status))
            ->with('siswa.user')
            ->orderBy('created_at', $sortDirection)
            ->orderBy('id', $sortDirection)
            ->paginate(10)
            ->withQueryString();

        return view('dudi.logbook', compact('dudi', 'logbooks', 'status', 'sortDirection'));
    }

    public function fotoLogbook(Request $request, Jurnal $jurnal): BinaryFileResponse
    {
        $dudi = $this->dudiOrFail($request);
        abort_unless($this->journalBelongsToDudi($dudi, $jurnal), 403);
        abort_unless($jurnal->foto !== null, 404);

        $path = Storage::disk('public')->path($jurnal->foto);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Disposition' => 'inline']);
    }

    public function kehadiran(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'siswa_id' => ['nullable', 'integer', 'exists:siswas,id'],
        ]);

        if (isset($filters['siswa_id']) && ! $this->studentHasApprovedPlacement($dudi, (int) $filters['siswa_id'])) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa tidak memiliki penempatan yang disetujui di mitra Anda.',
            ]);
        }

        $siswas = $this->assignedStudents($dudi)->with('user')->orderBy('nama')->get();
        $assignedAttendance = Absensi::query()
            ->whereHas('siswa.penempatans', fn ($query) => $query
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

        return view('dudi.kehadiran', compact('dudi', 'siswas', 'attendanceRecords', 'filters'));
    }

    public function feedback(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $feedbacks = $dudi->feedback()
            ->with(['siswa.user'])
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $siswas = $this->assignedStudents($dudi)->with('user')->orderBy('nama')->get();

        return view('dudi.feedback', compact('dudi', 'feedbacks', 'siswas'));
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $data = $request->validate([
            'penempatan_id' => [
                'nullable',
                'integer',
                Rule::exists('penempatans', 'id')
                    ->where('dudi_id', $dudi->id)
                    ->where('status', 'disetujui'),
            ],
            'siswa_id' => [
                Rule::requiredIf(fn (): bool => $request->input('kategori') !== 'Masukan untuk sekolah'),
                'nullable',
                'integer',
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

        $penempatanId = $data['kategori'] === 'Masukan untuk sekolah'
            ? null
            : ($data['penempatan_id'] ?? null);
        if ($penempatanId === null && isset($data['siswa_id'])) {
            $penempatanId = $dudi->penempatans()
                ->where('siswa_id', $data['siswa_id'])
                ->where('status', 'disetujui')
                ->latest('id')
                ->value('id');
        }

        $dudi->feedback()->create([
            'penempatan_id' => $penempatanId,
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
        $selectedPeriod = $this->defaultPeriod($dudi);
        $periodId = $selectedPeriod?->id;
        $siswas = $this->assignedStudents($dudi, $periodId)
            ->with(['user', 'penempatans' => fn ($query) => $query
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->where('periode_pkl_id', $periodId), 'penilaians' => fn ($query) => $query
                ->where('penilai', 'Industri')
                ->where('periode_pkl_id', $periodId)])
            ->orderBy('nama')->paginate(15);
        $unassessedPlacements = Penempatan::query()
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui')
            ->when($periodId, fn ($query) => $query->where('periode_pkl_id', $periodId))
            ->whereNotExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('penilaians')
                ->whereColumn('penilaians.siswa_id', 'penempatans.siswa_id')
                ->whereColumn('penilaians.periode_pkl_id', 'penempatans.periode_pkl_id')
                ->where('penilaians.penilai', 'Industri'));
        $this->markDudiMenuItemsAsRead($request->user()->id, 'penilaian', $unassessedPlacements);
        $rubrikPenilaian = RubrikPenilaian::query()
            ->orderBy('nilai_min')
            ->get()
            ->groupBy('komponen');

        return view('dudi.penilaian', [
            'dudi' => $dudi,
            'periodePkl' => $selectedPeriod,
            'siswas' => $siswas,
            'komponenRubrik' => RubrikPenilaian::COMPONENTS,
            'rubrikPenilaian' => $rubrikPenilaian,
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

        return view('dudi.pengaturan', compact('dudi', 'officeLocation', 'profileHistories', 'user'));
    }

    public function updateOfficeLocation(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $location = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['required', 'numeric', 'min:0', 'max:5'],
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
            'name' => ['required', 'string', 'max:255'],
            'nama_dudi' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'pimpinan' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($request, $dudi, $data): void {
            $user = $request->user();
            $dudiChanges = collect($data)->except('name')->all();
            $changes = [];

            if ($user->name !== $data['name']) {
                $changes['nama_pembimbing'] = [
                    'before' => $user->name,
                    'after' => $data['name'],
                ];
                $user->update(['name' => $data['name']]);
            }

            foreach ($dudiChanges as $attribute => $value) {
                $currentValue = $dudi->getAttribute($attribute);

                if ($currentValue !== $value) {
                    $changes[$attribute] = [
                        'before' => $currentValue,
                        'after' => $value,
                    ];
                }
            }

            if ($dudiChanges !== []) {
                $dudi->update($dudiChanges);
            }

            if ($changes !== []) {
                $dudi->profileHistories()->create([
                    'user_id' => $user->id,
                    'changes' => $changes,
                ]);
            }
        });

        return to_route('dudi.pengaturan')->with('status', 'Profil DUDI berhasil diperbarui.');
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
        $selectedPeriod = $this->defaultPeriod($dudi);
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

        DB::transaction(function () use ($placement, $selectedPeriod, $siswa, $data, $dudi): void {
            $period = PeriodePkl::query()->lockForUpdate()->findOrFail($selectedPeriod->id);
            $lockedPlacement = Penempatan::query()->lockForUpdate()->findOrFail($placement->id);
            abort_unless($lockedPlacement->dudi_id === $dudi->id && $lockedPlacement->status === 'disetujui', 403);
            abort_if($lockedPlacement->nilai_terkunci_at !== null || $period->nilai_dirilis_at !== null, 409, 'Nilai sudah dikunci atau dirilis dan tidak dapat diubah.');

            $previousAssessment = Penilaian::query()
                ->where('siswa_id', $siswa->id)
                ->where('penilai', 'Industri')
                ->where('periode_pkl_id', $period->id)
                ->first();
            $assessment = Penilaian::updateOrCreate(
                ['siswa_id' => $siswa->id, 'penilai' => 'Industri', 'periode_pkl_id' => $period->id],
                [
                    'nilai_teknis' => (int) round($data['nilai_teknis']),
                    'nilai_non_teknis' => (int) round($data['nilai_non_teknis']),
                    'catatan' => $data['catatan'] ?? null,
                ]
            );
            DB::table('audit_nilai_pkl')->insert([
                'periode_pkl_id' => $period->id,
                'siswa_id' => $siswa->id,
                'user_id' => Auth::id(),
                'aksi' => $previousAssessment ? 'nilai_dudi_diperbarui' : 'nilai_dudi_dimasukkan',
                'alasan' => null,
                'perubahan' => json_encode([
                    'sebelum' => $previousAssessment?->only(['nilai_teknis', 'nilai_non_teknis', 'catatan']),
                    'sesudah' => $assessment->only(['nilai_teknis', 'nilai_non_teknis', 'catatan']),
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('status', 'Penilaian lapangan untuk siswa '.$siswa->nama.' berhasil disimpan.');
    }

    public function approveLogbook(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $jurnal->loadMissing('siswa');

        if (! $jurnal->siswa || ! $this->journalBelongsToDudi($dudi, $jurnal)) {
            abort(403, 'Akses ditolak! Anda hanya berhak mengesahkan logbook siswa magang di mitra perusahaan Anda.');
        }

        abort_unless($jurnal->status === 'Pending' && ! $jurnal->is_draft, 409);

        $catatan = $request->filled('catatan')
            ? $request->input('catatan')
            : ($request->filled('catatan_pembimbing') ? $request->input('catatan_pembimbing') : null);

        $jurnal->update([
            'status' => 'Disetujui',
            'catatan_pembimbing' => $catatan,
        ]);

        return back()->with('status', 'Logbook atas nama '.$jurnal->siswa->nama.' berhasil disahkan.');
    }

    public function requestLogbookRevision(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $jurnal->loadMissing('siswa');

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

        $jurnal->update([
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

        if (! $dudi) {
            abort(403, 'Profil mitra DUDI tidak ditemukan atau belum terhubung dengan akun Anda.');
        }

        return $dudi;
    }

    private function assignedStudents(Dudi $dudi, ?int $periodId = null): Builder
    {
        return Siswa::query()
            ->whereHas('penempatans', fn ($query) => $query
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($periodId, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodId)));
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

    private function studentHasApprovedPlacement(Dudi $dudi, int $siswaId, ?int $periodId = null): bool
    {
        return Siswa::query()
            ->whereKey($siswaId)
            ->whereHas('penempatans', fn ($query) => $query
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($periodId, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodId)))
            ->exists();
    }

    private function defaultPeriod(Dudi $dudi): ?PeriodePkl
    {
        $periods = PeriodePkl::query()
            ->whereHas('penempatans', fn ($query) => $query->where('dudi_id', $dudi->id))
            ->orderByDesc('tanggal_mulai')
            ->get(['id', 'status', 'tanggal_mulai']);

        return $periods->firstWhere('status', 'berjalan') ?? $periods->first();
    }

    private function journalBelongsToDudi(Dudi $dudi, Jurnal $jurnal): bool
    {
        return Penempatan::query()
            ->where('siswa_id', $jurnal->siswa_id)
            ->where('dudi_id', $dudi->id)
            ->where('status', 'disetujui')
            ->whereHas('periodePkl', fn ($query) => $query
                ->whereDate('tanggal_mulai', '<=', $jurnal->tanggal)
                ->whereDate('tanggal_selesai', '>=', $jurnal->tanggal))
            ->exists();
    }
}

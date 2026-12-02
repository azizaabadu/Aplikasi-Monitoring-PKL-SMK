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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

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
        ['periods' => $periods, 'selectedPeriod' => $selectedPeriod] = $this->periodContext($request, $dudi);
        $periodId = $selectedPeriod?->id;
        $siswas = $this->assignedStudents($dudi, $periodId)->with('user')->orderBy('nama')->get();
        $logbooks = $dudi
            ? Jurnal::query()->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($periodId, fn ($query) => $query->where('periode_pkl_id', $periodId)))
                ->where('is_draft', false)->where('status', 'Pending')->with('siswa.user')
                ->when($selectedPeriod, fn ($query) => $query
                    ->whereDate('tanggal', '>=', $selectedPeriod->tanggal_mulai)
                    ->whereDate('tanggal', '<=', $selectedPeriod->tanggal_selesai))
                ->latest('tanggal')->take(5)->get()
            : collect();
        $pendingCount = $dudi
            ? Jurnal::query()->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($periodId, fn ($query) => $query->where('periode_pkl_id', $periodId)))
                ->where('is_draft', false)->where('status', 'Pending')
                ->when($selectedPeriod, fn ($query) => $query
                    ->whereDate('tanggal', '>=', $selectedPeriod->tanggal_mulai)
                    ->whereDate('tanggal', '<=', $selectedPeriod->tanggal_selesai))
                ->count()
            : 0;
        $assessedCount = $dudi
            ? $this->assignedStudents($dudi, $periodId)
                ->whereHas('penilaians', fn ($query) => $query
                    ->where('penilai', 'Industri')
                    ->where('periode_pkl_id', $periodId))->count()
            : 0;
        $attendanceRecords = $dudi
            ? Absensi::query()
                ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                    ->where('dudi_id', $dudi->id)
                    ->where('status', 'disetujui')
                    ->when($periodId, fn ($query) => $query->where('periode_pkl_id', $periodId)))
                ->whereDate('tanggal', today())
                ->when($selectedPeriod, fn ($query) => $query
                    ->whereDate('tanggal', '>=', $selectedPeriod->tanggal_mulai)
                    ->whereDate('tanggal', '<=', $selectedPeriod->tanggal_selesai))
                ->with('siswa:id,nama,kelas,jurusan')
                ->latest('jam_masuk')
                ->get()
            : collect();
        $attendanceToday = $attendanceRecords->where('status', 'Hadir')->count();
        $feedbackCount = $dudi->feedback()
            ->where('status', 'baru')
            ->where(function ($query) use ($periodId): void {
                $query->whereHas('penempatan', fn ($placementQuery) => $placementQuery
                    ->where('periode_pkl_id', $periodId))
                    ->orWhereNull('penempatan_id');
            })
            ->count();
        $pendingPlacements = $dudi
            ? $dudi->penempatans()
                ->where('status', 'menunggu_dudi')
                ->when($periodId, fn ($query) => $query->where('periode_pkl_id', $periodId))
                ->with(['siswa:id,nama,nis,kelas', 'periodePkl:id,tahun_ajaran'])
                ->latest()
                ->take(5)
                ->get()
            : collect();

        return view('dudi.dashboard', compact(
            'dudi',
            'periods',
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
        ['periods' => $periods, 'selectedPeriod' => $selectedPeriod] = $this->periodContext($request, $dudi);
        $penempatans = $dudi->penempatans()
            ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui', 'ditolak'])
            ->when($selectedPeriod, fn ($query) => $query->where('periode_pkl_id', $selectedPeriod->id))
            ->with(['siswa.user', 'periodePkl'])
            ->latest()
            ->paginate(15);

        return view('dudi.penempatan', compact('dudi', 'penempatans', 'periods', 'selectedPeriod'));
    }

    public function acceptPlacement(Request $request, Penempatan $penempatan): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);

        abort_unless((int) $penempatan->dudi_id === (int) $dudi->id, 403);
        abort_unless($penempatan->status === 'menunggu_dudi', 409);

        DB::transaction(function () use ($penempatan): void {
            $lockedPlacement = Penempatan::query()->lockForUpdate()->findOrFail($penempatan->id);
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
        ['periods' => $periods, 'selectedPeriod' => $selectedPeriod] = $this->periodContext($request, $dudi);
        $status = $request->query('status', 'Pending');
        $logbooks = Jurnal::query()
            ->whereHas('siswa.penempatans', fn ($placementQuery) => $placementQuery
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($selectedPeriod, fn ($query) => $query->where('periode_pkl_id', $selectedPeriod->id)))
            ->where('is_draft', false)
            ->when($selectedPeriod, fn ($query) => $query
                ->whereDate('tanggal', '>=', $selectedPeriod->tanggal_mulai)
                ->whereDate('tanggal', '<=', $selectedPeriod->tanggal_selesai))
            ->when(in_array($status, ['Pending', 'Disetujui', 'Ditolak'], true), fn ($query) => $query->where('status', $status))
            ->with('siswa.user')->latest('tanggal')->paginate(10)->withQueryString();

        return view('dudi.logbook', compact('dudi', 'logbooks', 'status', 'periods', 'selectedPeriod'));
    }

    public function kehadiran(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        ['periods' => $periods, 'selectedPeriod' => $selectedPeriod] = $this->periodContext($request, $dudi);
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'siswa_id' => ['nullable', 'integer', 'exists:siswas,id'],
        ]);
        $periodId = $selectedPeriod?->id;

        if (isset($filters['siswa_id']) && ! $this->studentHasApprovedPlacement($dudi, (int) $filters['siswa_id'], $periodId)) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa tidak memiliki penempatan pada periode yang dipilih.',
            ]);
        }

        $siswas = $this->assignedStudents($dudi, $periodId)->with('user')->orderBy('nama')->get();
        $attendanceRecords = Absensi::query()
            ->whereHas('siswa.penempatans', fn ($query) => $query
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui')
                ->when($periodId, fn ($placementQuery) => $placementQuery->where('periode_pkl_id', $periodId)))
            ->when($selectedPeriod, fn ($query) => $query
                ->whereDate('tanggal', '>=', $selectedPeriod->tanggal_mulai)
                ->whereDate('tanggal', '<=', $selectedPeriod->tanggal_selesai))
            ->when($filters['tanggal'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', $tanggal))
            ->when($filters['siswa_id'] ?? null, fn ($query, $siswaId) => $query->where('siswa_id', $siswaId))
            ->with('siswa:id,nama,nis,kelas,jurusan')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->paginate(20)
            ->withQueryString();

        return view('dudi.kehadiran', compact('dudi', 'periods', 'selectedPeriod', 'siswas', 'attendanceRecords', 'filters'));
    }

    public function feedback(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        ['periods' => $periods, 'selectedPeriod' => $selectedPeriod] = $this->periodContext($request, $dudi);
        $feedbacks = $dudi->feedback()
            ->when($selectedPeriod, fn ($query) => $query->where(function ($feedbackQuery) use ($selectedPeriod): void {
                $feedbackQuery->whereHas('penempatan', fn ($placementQuery) => $placementQuery
                    ->where('periode_pkl_id', $selectedPeriod->id))
                    ->orWhereNull('penempatan_id');
            }))
            ->with(['siswa.user', 'penempatan.periodePkl'])
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $siswas = $this->assignedStudents($dudi, $selectedPeriod?->id)->with('user')->orderBy('nama')->get();

        return view('dudi.feedback', compact('dudi', 'feedbacks', 'siswas', 'periods', 'selectedPeriod'));
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $data = $request->validate([
            'periode_pkl_id' => ['nullable', 'integer'],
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
        $periodId = isset($data['periode_pkl_id']) ? (int) $data['periode_pkl_id'] : null;

        if ($data['kategori'] !== 'Masukan untuk sekolah' && $periodId !== null
            && ! Penempatan::query()
                ->where('dudi_id', $dudi->id)
                ->where('periode_pkl_id', $periodId)
                ->where('status', 'disetujui')
                ->exists()) {
            throw ValidationException::withMessages([
                'periode_pkl_id' => 'Periode yang dipilih tidak memiliki penempatan aktif di mitra Anda.',
            ]);
        }

        if (isset($data['siswa_id']) && ! $this->studentHasApprovedPlacement($dudi, (int) $data['siswa_id'], $periodId)) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa tidak memiliki penempatan di mitra Anda pada periode yang dipilih.',
            ]);
        }

        if (isset($data['penempatan_id']) && isset($data['siswa_id'])) {
            $placementMatchesStudent = Penempatan::query()
                ->whereKey($data['penempatan_id'])
                ->where('siswa_id', $data['siswa_id'])
                ->when($periodId, fn ($query) => $query->where('periode_pkl_id', $periodId))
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
                ->when($periodId, fn ($query) => $query->where('periode_pkl_id', $periodId))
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

        return to_route('dudi.feedback', array_filter(['periode_pkl_id' => $periodId]))
            ->with('status', 'Umpan balik berhasil disimpan.');
    }

    public function penilaian(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        ['periods' => $periods, 'selectedPeriod' => $selectedPeriod] = $this->periodContext($request, $dudi);
        $periodId = $selectedPeriod?->id;
        $siswas = $this->assignedStudents($dudi, $periodId)
            ->with(['user', 'penilaians' => fn ($query) => $query
                ->where('penilai', 'Industri')
                ->where('periode_pkl_id', $periodId)])
            ->orderBy('nama')->paginate(15);
        $rubrikPenilaian = RubrikPenilaian::query()
            ->orderBy('nilai_min')
            ->get()
            ->groupBy('komponen');

        return view('dudi.penilaian', [
            'dudi' => $dudi,
            'siswas' => $siswas,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'komponenRubrik' => RubrikPenilaian::COMPONENTS,
            'rubrikPenilaian' => $rubrikPenilaian,
        ]);
    }

    public function pengaturan(Request $request): View
    {
        $dudi = $this->dudiOrFail($request);
        $profileHistories = $dudi->profileHistories()
            ->with('user:id,name')
            ->latest()
            ->paginate(10);
        $user = $request->user();

        return view('dudi.pengaturan', compact('dudi', 'profileHistories', 'user'));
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
        ['selectedPeriod' => $selectedPeriod] = $this->periodContext($request, $dudi);
        if (! $selectedPeriod) {
            throw ValidationException::withMessages([
                'periode_pkl_id' => 'Pilih periode yang memiliki penempatan sebelum menyimpan nilai.',
            ]);
        }

        if (! $this->studentHasApprovedPlacement($dudi, (int) $siswa->id, $selectedPeriod->id)) {
            abort(403, 'Akses ditolak! Anda hanya dapat menilai siswa yang magang di mitra Anda.');
        }

        $data = $request->validate([
            'nilai_teknis' => ['required', 'numeric', 'between:0,100'],
            'nilai_non_teknis' => ['required', 'numeric', 'between:0,100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'nilai_teknis.required' => 'Nilai kompetensi teknis wajib diisi.',
            'nilai_non_teknis.required' => 'Nilai sikap/etika kerja wajib diisi.',
        ]);

        Penilaian::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'penilai' => 'Industri',
                'periode_pkl_id' => $selectedPeriod->id,
            ],
            [
                'nilai_teknis' => (int) round($data['nilai_teknis']),
                'nilai_non_teknis' => (int) round($data['nilai_non_teknis']),
                'catatan' => $data['catatan'] ?? null,
            ]
        );

        return back()->with('status', 'Penilaian lapangan untuk siswa '.$siswa->nama.' berhasil disimpan.');
    }

    public function approveLogbook(Request $request, Jurnal $jurnal): RedirectResponse
    {
        $dudi = $this->dudiOrFail($request);
        $periodId = $request->filled('periode_pkl_id')
            ? $this->periodContext($request, $dudi)['selectedPeriod']?->id
            : null;
        $jurnal->loadMissing('siswa');

        if (! $jurnal->siswa || ! $this->studentHasApprovedPlacement($dudi, (int) $jurnal->siswa->id, $periodId)) {
            abort(403, 'Akses ditolak! Anda hanya berhak mengesahkan logbook siswa magang di mitra perusahaan Anda.');
        }

        abort_unless($this->journalMatchesPeriod($jurnal, $periodId), 403);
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
        $periodId = $request->filled('periode_pkl_id')
            ? $this->periodContext($request, $dudi)['selectedPeriod']?->id
            : null;
        $jurnal->loadMissing('siswa');

        if (! $jurnal->siswa || ! $this->studentHasApprovedPlacement($dudi, (int) $jurnal->siswa->id, $periodId)) {
            abort(403, 'Akses ditolak! Anda hanya berhak memeriksa logbook siswa magang di mitra perusahaan Anda.');
        }

        abort_unless($this->journalMatchesPeriod($jurnal, $periodId), 403);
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

    /**
     * @return array{periods: EloquentCollection<int, PeriodePkl>, selectedPeriod: PeriodePkl|null}
     */
    private function periodContext(Request $request, Dudi $dudi): array
    {
        $periods = PeriodePkl::query()
            ->whereHas('penempatans', fn ($query) => $query->where('dudi_id', $dudi->id))
            ->orderByDesc('tanggal_mulai')
            ->get();
        $requestedPeriodId = $request->input('periode_pkl_id');

        if ($requestedPeriodId !== null && $requestedPeriodId !== '') {
            abort_unless(
                filter_var($requestedPeriodId, FILTER_VALIDATE_INT) !== false
                    && $periods->contains('id', (int) $requestedPeriodId),
                404
            );
            $selectedPeriod = $periods->firstWhere('id', (int) $requestedPeriodId);
        } else {
            $selectedPeriod = $periods->firstWhere('status', 'berjalan') ?? $periods->first();
        }

        return compact('periods', 'selectedPeriod');
    }

    private function journalMatchesPeriod(Jurnal $jurnal, ?int $periodId): bool
    {
        if ($periodId === null) {
            return true;
        }

        $period = PeriodePkl::query()->findOrFail($periodId);

        return Jurnal::query()
            ->whereKey($jurnal->id)
            ->whereDate('tanggal', '>=', $period->tanggal_mulai)
            ->whereDate('tanggal', '<=', $period->tanggal_selesai)
            ->exists();
    }
}

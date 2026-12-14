<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiCancellationRequest;
use App\Models\DudiKuota;
use App\Models\DudiPartnershipRequest;
use App\Models\DudiSekolah;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Support\DudiDirectoryService;
use App\Support\TenantContext;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class MitraDudiController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = $this->schoolId();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'menunggu', 'ditolak', 'dibatalkan', 'belum'])],
            'periode_pkl_id' => ['nullable', 'integer', Rule::exists('periode_pkl', 'id')->where('sekolah_id', $schoolId)],
        ]);
        $period = isset($filters['periode_pkl_id'])
            ? PeriodePkl::query()->findOrFail($filters['periode_pkl_id'])
            : $this->activePeriod();
        $periodId = $period?->id;
        $query = Dudi::query()
            ->with(['kemitraanSekolah' => fn ($builder) => $builder->where('sekolah_id', $schoolId)])
            ->with(['kuotas' => function ($builder) use ($periodId, $schoolId): void {
                $builder->where('sekolah_id', $schoolId);
                if ($periodId === null) {
                    $builder->whereRaw('1 = 0');
                } else {
                    $builder->where('periode_pkl_id', $periodId);
                }
            }])
            ->withCount(['penempatans as periode_penempatans_count' => function (Builder $builder) use ($periodId): void {
                if ($periodId === null) {
                    $builder->whereRaw('1 = 0');
                } else {
                    $builder->where('periode_pkl_id', $periodId)->where('status', '<>', 'ditolak');
                }
            }])
            ->when($filters['q'] ?? null, function (Builder $builder, string $search): void {
                $builder->where(function (Builder $query) use ($search): void {
                    $query->where('nama_dudi', 'like', '%'.$search.'%')
                        ->orWhere('alamat', 'like', '%'.$search.'%')
                        ->orWhere('nomor_identitas_usaha', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, function (Builder $builder, string $status) use ($schoolId): void {
                if ($status === 'belum') {
                    $builder->whereDoesntHave('kemitraanSekolah', fn (Builder $query) => $query->where('sekolah_id', $schoolId));
                } else {
                    $builder->whereHas('kemitraanSekolah', fn (Builder $query) => $query->where('sekolah_id', $schoolId)->where('status', $status));
                }
            })
            ->orderBy('nama_dudi');

        $dudis = $query->paginate(15)->withQueryString();
        $partnerships = DudiSekolah::query()->where('sekolah_id', $schoolId);
        $totalDudiAktif = (clone $partnerships)->where('status', 'aktif')->count();
        $totalUsulanMitra = (clone $partnerships)->where('status', 'menunggu')->count();
        $activeDudiIds = DudiSekolah::query()->where('sekolah_id', $schoolId)->where('status', 'aktif')->select('dudi_id');
        $totalKuota = $periodId === null
            ? 0
            : DudiKuota::query()->where('sekolah_id', $schoolId)->where('periode_pkl_id', $periodId)->whereIn('dudi_id', $activeDudiIds)->sum('kuota');
        $totalTerisi = $periodId === null
            ? 0
            : Penempatan::query()->where('sekolah_id', $schoolId)->where('periode_pkl_id', $periodId)->whereIn('dudi_id', $activeDudiIds)->where('status', '<>', 'ditolak')->count();
        $persentaseTerisi = $totalKuota > 0 ? min(100, round($totalTerisi / $totalKuota * 100, 1)) : 0;
        $periods = PeriodePkl::query()->orderByDesc('tanggal_mulai')->get(['id', 'tahun_ajaran', 'status']);

        $candidateIds = $request->session()->pull('dudi_similarity_candidate_ids', []);
        $similarDudis = is_array($candidateIds)
            ? Dudi::query()->whereIn('id', $candidateIds)->get(['id', 'nama_dudi', 'bidang_usaha', 'alamat', 'kontak', 'aktif', 'nomor_identitas_usaha'])
            : collect();
        $credentials = $this->pullCredentials($request);

        return view('admin.dudi-mou', compact(
            'dudis', 'period', 'periods', 'filters', 'similarDudis', 'credentials',
            'totalDudiAktif', 'totalUsulanMitra', 'totalKuota', 'totalTerisi', 'persentaseTerisi', 'schoolId'
        ));
    }

    public function store(Request $request, DudiDirectoryService $directory): RedirectResponse
    {
        $data = $request->validate([
            'nama_dudi' => ['required', 'string', 'max:255'],
            'nomor_identitas_usaha' => ['nullable', 'string', 'max:255'],
            'bidang_usaha' => ['nullable', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'pimpinan' => ['required', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'jurusan' => ['nullable', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')],
            'kuota' => ['nullable', 'integer', 'between:0,65535'],
        ]);
        $identity = trim((string) ($data['nomor_identitas_usaha'] ?? ''));
        if ($identity !== '' && Dudi::query()->where('nomor_identitas_usaha', $identity)->exists()) {
            throw ValidationException::withMessages([
                'nomor_identitas_usaha' => 'Nomor identitas usaha sudah dipakai. Cari DUDI tersebut lalu ajukan kemitraan.',
            ]);
        }

        $similarDudis = $directory->similarProfiles($data['nama_dudi'], $data['alamat']);
        if ($similarDudis->isNotEmpty()) {
            $request->session()->flash('dudi_similarity_candidate_ids', $similarDudis->modelKeys());

            return back()->withInput()->with('error', 'Ada DUDI dengan nama atau alamat yang mirip. Periksa kandidat sebelum membuat profil baru.');
        }

        $password = Str::random(20);
        $periodId = $this->activePeriod()?->id;
        $created = $directory->createForSchool([
            'name' => $data['pimpinan'],
            'username' => $data['username'],
            'password' => $password,
            'nama_dudi' => $data['nama_dudi'],
            'nomor_identitas_usaha' => $identity !== '' ? $identity : null,
            'bidang_usaha' => $data['bidang_usaha'] ?? null,
            'alamat' => $data['alamat'],
            'pimpinan' => $data['pimpinan'],
            'kontak' => $data['kontak'] ?? null,
            'jurusan' => $data['jurusan'] ?? null,
            'kuota' => isset($data['kuota']) ? (int) $data['kuota'] : null,
        ], $this->schoolId(), $periodId);

        $request->session()->put('dudi_created_credentials', Crypt::encryptString(json_encode([
            'name' => $created['user']->name,
            'username' => $created['user']->username,
            'password' => $password,
            'dudi' => $created['dudi']->nama_dudi,
        ], JSON_THROW_ON_ERROR)));

        return to_route('admin.dudi-mou')->with('status', 'Profil dan akun DUDI dibuat. Kemitraan sekolah ini aktif. Simpan kredensial yang ditampilkan sekarang.');
    }

    public function requestPartnership(Request $request, Dudi $dudi): RedirectResponse
    {
        abort_unless($dudi->aktif, 404);
        $schoolId = $this->schoolId();

        DB::transaction(function () use ($dudi, $request, $schoolId): void {
            $partnership = DudiSekolah::query()
                ->where('sekolah_id', $schoolId)
                ->where('dudi_id', $dudi->id)
                ->lockForUpdate()
                ->first();
            if ($partnership?->status === 'aktif') {
                throw ValidationException::withMessages(['kemitraan' => 'Kemitraan dengan DUDI ini sudah aktif.']);
            }
            if ($partnership?->status === 'menunggu') {
                throw ValidationException::withMessages(['kemitraan' => 'Pengajuan kemitraan ini masih menunggu jawaban DUDI.']);
            }

            if ($partnership === null) {
                $partnership = DudiSekolah::query()->create([
                    'sekolah_id' => $schoolId,
                    'dudi_id' => $dudi->id,
                    'status' => 'menunggu',
                    'tanggal' => now()->toDateString(),
                    'dibuat_oleh' => $schoolId,
                ]);
            } else {
                $partnership->update(['status' => 'menunggu', 'tanggal' => now()->toDateString(), 'dibuat_oleh' => $schoolId]);
            }

            DudiPartnershipRequest::query()->create([
                'sekolah_id' => $schoolId,
                'dudi_id' => $dudi->id,
                'requested_by' => $request->user()->id,
                'status' => 'menunggu',
                'requested_at' => now(),
            ]);
        });

        return to_route('admin.dudi-mou')->with('status', 'Pengajuan kemitraan dikirim. DUDI belum dapat melihat data siswa sekolah ini sampai menyetujui.');
    }

    public function requestCancellation(Request $request, Dudi $dudi): RedirectResponse
    {
        $schoolId = $this->schoolId();
        abort_unless(DudiSekolah::query()->where('sekolah_id', $schoolId)->where('dudi_id', $dudi->id)->where('status', 'aktif')->exists(), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        DB::transaction(function () use ($data, $dudi, $request, $schoolId): void {
            if (DudiCancellationRequest::query()->where('sekolah_id', $schoolId)->where('dudi_id', $dudi->id)->where('status', 'menunggu')->exists()) {
                throw ValidationException::withMessages(['cancellation' => 'Permintaan pembatalan masih menunggu jawaban DUDI.']);
            }
            if ($dudi->penempatans()->where('sekolah_id', $schoolId)->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui'])->exists()) {
                throw ValidationException::withMessages(['cancellation' => 'Selesaikan atau pindahkan penempatan aktif sekolah ini sebelum mengajukan pembatalan.']);
            }
            DudiCancellationRequest::query()->create([
                'sekolah_id' => $schoolId,
                'dudi_id' => $dudi->id,
                'requested_by' => $request->user()->id,
                'status' => 'menunggu',
                'reason' => $data['reason'],
                'requested_at' => now(),
            ]);
        });

        return to_route('admin.dudi-mou')->with('status', 'Permintaan pembatalan kemitraan dikirim ke DUDI.');
    }

    private function schoolId(): int
    {
        $schoolId = app(TenantContext::class)->sekolahId();
        abort_if($schoolId === null, 403);
        abort_unless(Sekolah::query()->whereKey($schoolId)->where('aktif', true)->exists(), 403);

        return $schoolId;
    }

    private function activePeriod(): ?PeriodePkl
    {
        return PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")
            ->latest('tanggal_mulai')
            ->first();
    }

    /** @return array<string, string>|null */
    private function pullCredentials(Request $request): ?array
    {
        $payload = $request->session()->pull('dudi_created_credentials');
        if (! is_string($payload)) {
            return null;
        }
        try {
            $credentials = json_decode(Crypt::decryptString($payload), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        return is_array($credentials) ? $credentials : null;
    }
}

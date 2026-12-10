<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiPartnershipRequest;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MitraDudiController extends Controller
{
    public function index(): View
    {
        $periodePkl = $this->activePeriod();
        $activePeriodId = $periodePkl?->id;
        $dudis = Dudi::query()
            ->whereDoesntHave('cancellationRequests', fn (Builder $query) => $query->where('status', 'dikonfirmasi'))
            ->with([
                'user',
                'users' => fn ($query) => $query->where('aktif', true),
                'latestCancellationRequest.requester',
                'latestPartnershipRequest.requester',
                'latestPartnershipRequest.responder',
            ])
            ->with(['kuotas' => function (HasMany $query) use ($activePeriodId): void {
                if ($activePeriodId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('periode_pkl_id', $activePeriodId);
            }])
            ->withCount(['penempatans as periode_penempatans_count' => function (Builder $query) use ($activePeriodId): void {
                if ($activePeriodId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('periode_pkl_id', $activePeriodId)->where('status', '<>', 'ditolak');
            }])
            ->withCount(['penempatans as periode_penempatan_aktif_count' => function (Builder $query) use ($activePeriodId): void {
                if ($activePeriodId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('periode_pkl_id', $activePeriodId)
                    ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui']);
            }])
            ->orderBy('nama_dudi')
            ->get();
        $totalDudiAktif = Dudi::query()->where('aktif', true)->count();
        $totalDudiNonaktif = Dudi::query()
            ->where('aktif', false)
            ->whereDoesntHave('partnershipRequests', fn (Builder $query) => $query->where('status', 'menunggu'))
            ->count();
        $totalPembimbingDudi = User::query()->where('peran', 'pembimbing_dudi')->where('aktif', true)->count();
        $totalUsulanMitra = DudiPartnershipRequest::query()
            ->where('status', 'menunggu')
            ->count();
        $totalKuota = $activePeriodId === null
            ? 0
            : DudiKuota::query()->where('periode_pkl_id', $activePeriodId)->sum('kuota');
        $totalTerisi = $activePeriodId === null
            ? 0
            : Penempatan::query()->where('periode_pkl_id', $activePeriodId)->where('status', '<>', 'ditolak')->count();
        $persentaseTerisi = $totalKuota > 0 ? min(100, round($totalTerisi / $totalKuota * 100, 1)) : 0;

        return view('admin.dudi-mou', compact(
            'dudis',
            'periodePkl',
            'totalDudiAktif',
            'totalDudiNonaktif',
            'totalPembimbingDudi',
            'totalUsulanMitra',
            'totalKuota',
            'totalTerisi',
            'persentaseTerisi'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_dudi' => [
                'required',
                'string',
                'max:255',
                Rule::unique('dudis', 'nama_dudi'),
            ],
            'bidang_usaha' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'kontak' => ['required', 'string', 'max:50'],
            'jurusan' => ['required', 'string', 'max:100'],
            'kuota' => ['required', 'integer', 'between:1,65535'],
        ], [
            'nama_dudi.unique' => 'Nama perusahaan ini sudah terdaftar sebagai mitra DUDI.',
        ]);
        $periodePkl = $this->activePeriod();

        if ($periodePkl === null) {
            return back()->withErrors(['periode' => 'Atur periode PKL berstatus pengajuan atau berjalan sebelum menambah mitra.'])->withInput();
        }

        DB::transaction(function () use ($data, $periodePkl, $request): void {
            $dudi = Dudi::query()->create([
                'nama_dudi' => $data['nama_dudi'],
                'bidang_usaha' => $data['bidang_usaha'],
                'alamat' => $data['alamat'],
                'kontak' => $data['kontak'],
                'jurusan' => $data['jurusan'],
                'kuota' => $data['kuota'],
                'aktif' => false,
            ]);

            $dudi->kuotas()->create([
                'periode_pkl_id' => $periodePkl->id,
                'kuota' => $data['kuota'],
            ]);

            $dudi->partnershipRequests()->create([
                'requested_by' => $request->user()->id,
                'status' => 'menunggu',
                'requested_at' => now(),
            ]);
        });

        return to_route('admin.dudi-mou')->with('status', 'Pengajuan kerja sama dengan '.$data['nama_dudi'].' berhasil dikirim. Mitra dapat digunakan setelah DUDI mengonfirmasi.');
    }

    public function requestCancellation(Request $request, Dudi $dudi): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $dudi, $request): void {
            $lockedDudi = Dudi::query()->lockForUpdate()->findOrFail($dudi->id);

            if (! $lockedDudi->aktif) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Mitra ini sudah tidak aktif.',
                ]);
            }

            $activePeriodId = $this->activePeriod()?->id;
            if ($activePeriodId !== null && $lockedDudi->penempatans()
                ->where('periode_pkl_id', $activePeriodId)
                ->whereIn('status', ['menunggu_dudi', 'menunggu_persetujuan', 'disetujui'])
                ->exists()) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Selesaikan atau pindahkan penempatan siswa aktif sebelum mengajukan pembatalan mitra.',
                ]);
            }

            if (! $lockedDudi->users()->where('users.aktif', true)->exists()
                && ! ($lockedDudi->user?->aktif ?? false)) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Hubungkan akun Pembimbing DUDI aktif agar mitra dapat menerima dan mengonfirmasi permintaan.',
                ]);
            }

            if ($lockedDudi->cancellationRequests()->where('status', 'menunggu')->exists()) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Permintaan pembatalan mitra ini masih menunggu konfirmasi.',
                ]);
            }

            $lockedDudi->cancellationRequests()->create([
                'requested_by' => $request->user()->id,
                'status' => 'menunggu',
                'reason' => $data['reason'],
                'requested_at' => now(),
            ]);
        });

        return to_route('admin.dudi-mou')->with('status', 'Permintaan pembatalan dikirim ke Pembimbing DUDI untuk dikonfirmasi.');
    }

    private function activePeriod(): ?PeriodePkl
    {
        return PeriodePkl::query()
            ->whereIn('status', ['berjalan', 'pengajuan'])
            ->orderByRaw("CASE WHEN status = 'berjalan' THEN 0 ELSE 1 END")
            ->latest('tanggal_mulai')
            ->first();
    }
}

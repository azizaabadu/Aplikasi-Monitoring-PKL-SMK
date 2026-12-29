<?php

namespace App\Http\Controllers;

use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\Sekolah;
use App\Models\SertifikatDudi;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SertifikatDudiController extends Controller
{
    public function index(Request $request): View
    {
        $certificates = SertifikatDudi::query()
            ->whereIn('siswa_id', $this->studentIds($request))
            ->with(['siswa:id,nama,nis', 'dudi:id,nama_dudi'])
            ->latest()
            ->paginate(12);

        return view('shared.sertifikat', [
            'layout' => $this->layoutFor($request->user()->peran),
            'certificates' => $certificates,
        ]);
    }

    public function dudiIndex(Request $request): View
    {
        $dudi = $this->dudiFor($request);

        return view('shared.sertifikat-dudi', [
            'dudi' => $dudi,
            'siswas' => $this->assignedStudentsQuery($dudi)->orderBy('nama')->get(['id', 'nama', 'nis']),
            'certificates' => $dudi->sertifikatDudi()
                ->forDudi($dudi->id)
                ->whereIn('siswa_id', $this->assignedStudentsQuery($dudi)->select('id'))
                ->whereHas('sekolah', fn ($query) => $query->where('aktif', true))
                ->with('siswa:id,nama,nis')->latest()->paginate(12),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dudi = $this->dudiFor($request);
        $data = $request->validate([
            'siswa_id' => ['required', 'integer', Rule::exists('siswas', 'id')],
            'nomor' => ['nullable', 'string', 'max:100'],
            'tanggal_terbit' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:1500'],
            'halaman_depan' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'halaman_belakang' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $student = $this->assignedStudentsQuery($dudi)->findOrFail($data['siswa_id']);
        $frontPath = $request->file('halaman_depan')->store('sertifikat-dudi', 'local');
        $backPath = $request->file('halaman_belakang')->store('sertifikat-dudi', 'local');
        SertifikatDudi::query()->create([
            'sekolah_id' => $student->sekolah_id,
            'siswa_id' => $data['siswa_id'],
            'dudi_id' => $dudi->id,
            'uploaded_by' => $request->user()->id,
            'nomor' => $data['nomor'] ?? null,
            'tanggal_terbit' => $data['tanggal_terbit'] ?? null,
            'catatan' => $data['catatan'] ?? null,
            'halaman_depan' => $frontPath,
            'halaman_belakang' => $backPath,
        ]);

        return to_route('dudi.sertifikat')->with('status', 'Sertifikat digital dua sisi berhasil diunggah.');
    }

    public function file(Request $request, SertifikatDudi $sertifikatDudi, string $side): BinaryFileResponse
    {
        abort_unless(in_array($side, ['depan', 'belakang'], true), 404);
        abort_unless($this->canView($request, $sertifikatDudi), 403);
        $path = Storage::disk('local')->path($side === 'depan' ? $sertifikatDudi->halaman_depan : $sertifikatDudi->halaman_belakang);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Disposition' => 'inline']);
    }

    private function canView(Request $request, SertifikatDudi $certificate): bool
    {
        $user = $request->user();

        return match ($user->peran) {
            'admin', 'kepala_sekolah' => true,
            'pembimbing_dudi' => $user->aktif
                && $user->dudiProfiles()->whereKey($certificate->dudi_id)->where('dudis.aktif', true)->exists()
                && DudiSekolah::query()->where('dudi_id', $certificate->dudi_id)
                    ->where('sekolah_id', $certificate->sekolah_id)->where('status', 'aktif')->exists()
                && Sekolah::query()->whereKey($certificate->sekolah_id)->where('aktif', true)->exists()
                && Penempatan::query()->forDudi($certificate->dudi_id)
                    ->where('dudi_id', $certificate->dudi_id)
                    ->where('siswa_id', $certificate->siswa_id)
                    ->where('status', 'disetujui')
                    ->exists(),
            'guru' => (int) $certificate->siswa()->value('guru_id') === (int) $user->guru?->id,
            'siswa' => (int) $certificate->siswa()->value('user_id') === (int) $user->id,
            'orang_tua' => OrangTua::query()->where('user_id', $user->id)->where('siswa_id', $certificate->siswa_id)->exists(),
            default => false,
        };
    }

    private function studentIds(Request $request): Builder
    {
        $user = $request->user();
        if ($user->peran === 'guru') {
            return Siswa::query()->where('guru_id', $user->guru?->id ?? 0)->select('id');
        }
        if ($user->peran === 'pembimbing_dudi') {
            $dudiIds = $user->dudiProfiles()->where('dudis.aktif', true)->pluck('dudis.id')->map(fn ($id): int => (int) $id)->all();

            return Siswa::query()
                ->forDudis($dudiIds)
                ->whereHas('penempatans', fn (Builder $query) => $query
                    ->forDudis($dudiIds)
                    ->whereIn('dudi_id', $dudiIds)
                    ->where('status', 'disetujui'))
                ->select('id');
        }
        if ($user->peran === 'siswa') {
            return Siswa::query()->where('user_id', $user->id)->select('id');
        }
        if ($user->peran === 'orang_tua') {
            return OrangTua::query()->where('user_id', $user->id)->select('siswa_id');
        }

        return Siswa::query()->select('id');
    }

    private function assignedStudentsQuery(Dudi $dudi): Builder
    {
        return Siswa::query()
            ->forDudi($dudi->id)
            ->whereHas('penempatans', fn (Builder $query) => $query
                ->forDudi($dudi->id)
                ->where('dudi_id', $dudi->id)
                ->where('status', 'disetujui'));
    }

    private function dudiFor(Request $request): Dudi
    {
        $dudi = $request->user()->dudiProfiles()->where('dudis.aktif', true)->first();
        abort_unless($request->user()->aktif && $dudi !== null, 403, 'Profil DUDI tidak ditemukan.');

        return $dudi;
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
}

<?php

namespace App\Support;

use App\Models\Dudi;
use App\Models\DudiKuota;
use App\Models\DudiSekolah;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DudiDirectoryService
{
    /** @return Collection<int, Dudi> */
    public function similarProfiles(string $name, string $address): Collection
    {
        $normalizedName = $this->normalizeName($name);
        $normalizedAddress = $this->normalizeAddress($address);

        return Dudi::query()->get(['id', 'nama_dudi', 'nama_normalisasi', 'alamat', 'bidang_usaha', 'kontak', 'aktif', 'nomor_identitas_usaha'])
            ->filter(function (Dudi $dudi) use ($normalizedName, $normalizedAddress): bool {
                $candidateName = $dudi->nama_normalisasi ?: $this->normalizeName($dudi->nama_dudi);
                $nameSimilar = $this->isSimilar($normalizedName, $candidateName);
                $addressSimilar = $this->isSimilar($normalizedAddress, $this->normalizeAddress($dudi->alamat));

                return $nameSimilar || $addressSimilar;
            })
            ->take(5)
            ->values();
    }

    /** @param array{name: string, username: string, password: string, nama_dudi: string, nomor_identitas_usaha: ?string, bidang_usaha: ?string, alamat: string, pimpinan: ?string, kontak: ?string, jurusan: ?string, kuota: ?int} $data
     * @return array{dudi: Dudi, user: User}
     */
    public function createForSchool(array $data, int $schoolId, ?int $periodId = null): array
    {
        return DB::transaction(function () use ($data, $schoolId, $periodId): array {
            $identity = $this->normalizeIdentity((string) $data['nomor_identitas_usaha']);
            if ($identity !== '' && Dudi::query()->where('nomor_identitas_usaha', $identity)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'nomor_identitas_usaha' => 'Nomor identitas usaha sudah dipakai. Cari DUDI tersebut lalu ajukan kemitraan.',
                ]);
            }

            $normalizedName = $this->normalizeName($data['nama_dudi']);
            if (Dudi::query()->where('nama_normalisasi', $normalizedName)->exists()
                || Dudi::query()->whereNull('nama_normalisasi')->get(['nama_dudi'])
                    ->contains(fn (Dudi $profile): bool => $this->normalizeName($profile->nama_dudi) === $normalizedName)) {
                throw ValidationException::withMessages([
                    'nama_dudi' => 'DUDI dengan nama ini sudah terdaftar. Pilih DUDI tersebut dari hasil pencarian.',
                ]);
            }

            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => null,
                'password' => Hash::make($data['password']),
                'peran' => 'pembimbing_dudi',
                'aktif' => true,
                'sekolah_id' => null,
            ]);
            $dudi = new Dudi;
            $dudi->fill([
                'nama_dudi' => $data['nama_dudi'],
                'bidang_usaha' => $data['bidang_usaha'],
                'alamat' => $data['alamat'],
                'pimpinan' => $data['pimpinan'],
                'kontak' => $data['kontak'],
                'jurusan' => $data['jurusan'],
                'user_id' => $user->id,
                'aktif' => true,
            ]);
            $dudi->forceFill([
                'dibuat_oleh_sekolah_id' => $schoolId,
                'nomor_identitas_usaha' => $identity !== '' ? $identity : null,
                'nama_normalisasi' => $normalizedName,
            ])->save();
            $user->dudiProfiles()->attach($dudi->id);
            DudiSekolah::query()->create([
                'sekolah_id' => $schoolId,
                'dudi_id' => $dudi->id,
                'status' => 'aktif',
                'tanggal' => now()->toDateString(),
                'dibuat_oleh' => $schoolId,
            ]);
            if ($periodId !== null && $data['kuota'] !== null) {
                DudiKuota::query()->create([
                    'sekolah_id' => $schoolId,
                    'dudi_id' => $dudi->id,
                    'periode_pkl_id' => $periodId,
                    'kuota' => $data['kuota'],
                ]);
            }

            return ['dudi' => $dudi, 'user' => $user];
        });
    }

    public function normalizeName(string $name): string
    {
        $normalized = mb_strtolower($name);
        $normalized = preg_replace('/[^\pL\pN\s]/u', '', $normalized) ?? '';
        $normalized = preg_replace('/\s+/u', ' ', trim($normalized)) ?? '';

        return preg_replace('/^(pt|cv)\s+/u', '', $normalized) ?? $normalized;
    }

    public function normalizeIdentity(string $identity): string
    {
        return preg_replace('/[^\pL\pN]/u', '', mb_strtoupper(trim($identity))) ?? '';
    }

    private function normalizeAddress(string $address): string
    {
        return preg_replace('/\s+/u', ' ', trim(mb_strtolower($address))) ?? '';
    }

    private function isSimilar(string $value, string $candidate): bool
    {
        if ($value === '' || $candidate === '') {
            return false;
        }
        if (str_contains($value, $candidate) || str_contains($candidate, $value)) {
            return min(mb_strlen($value), mb_strlen($candidate)) >= 6;
        }

        similar_text($value, $candidate, $percentage);

        return $percentage >= 88;
    }
}

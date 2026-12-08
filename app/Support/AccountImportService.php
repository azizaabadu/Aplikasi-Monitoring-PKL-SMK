<?php

namespace App\Support;

use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountImportService
{
    public const ROLES = ['siswa', 'guru', 'orang_tua', 'pembimbing_dudi'];

    /** @var array<string, list<string>> */
    public const COLUMNS = [
        'siswa' => ['nis', 'nama', 'kelas', 'jurusan', 'nip_guru', 'asal_sekolah', 'alamat', 'kontak'],
        'guru' => ['nip', 'nama', 'kontak'],
        'orang_tua' => ['nis_siswa', 'nama', 'nama_ayah', 'nama_ibu', 'nama_wali', 'kontak', 'alamat'],
        'pembimbing_dudi' => ['nama_dudi', 'nomor_identitas_usaha', 'alamat', 'pimpinan', 'bidang_usaha', 'kontak', 'jurusan', 'kuota'],
    ];

    /** @return array{rows: list<array<string, mixed>>, errors: list<array{row: int, column: string, reason: string, action: string}>} */
    public function validate(string $role, array $rows, int $schoolId): array
    {
        if (! in_array($role, self::ROLES, true)) {
            return ['rows' => [], 'errors' => [['row' => 1, 'column' => 'peran', 'reason' => 'Peran ini tidak dapat diimpor.', 'action' => 'Pilih siswa, guru, orang tua, atau DUDI.']]];
        }

        $errors = [];
        $prepared = [];
        $seen = [];
        $allowed = [...self::COLUMNS[$role], '_row_number'];
        foreach ($rows as $row) {
            $line = (int) ($row['_row_number'] ?? 0);
            foreach (array_diff(array_keys($row), $allowed) as $column) {
                $errors[] = $this->error($line ?: 1, $column, 'Kolom tidak dikenal untuk peran ini.', 'Unduh template peran yang dipilih dan gunakan nama kolomnya.');
            }

            $values = [];
            foreach (self::COLUMNS[$role] as $column) {
                $values[$column] = trim((string) ($row[$column] ?? ''));
            }
            $values['_row_number'] = $line;
            $values['_role'] = $role;
            $this->validateFields($role, $values, $schoolId, $seen, $errors);
            $prepared[] = $values;
        }

        if ($rows === []) {
            $errors[] = $this->error(1, 'file', 'File tidak berisi baris data.', 'Isi minimal satu baris pada template lalu unggah kembali.');
        }

        return ['rows' => $prepared, 'errors' => $errors];
    }

    /** @param list<array<string, mixed>> $rows @return list<array{name: string, role: string, username: string, password: string}> */
    public function import(string $role, array $rows, int $schoolId): array
    {
        return DB::transaction(function () use ($rows, $schoolId, $role): array {
            $result = $this->validate($role, $rows, $schoolId);
            if ($result['errors'] !== []) {
                throw new \RuntimeException('Data berubah sejak pratinjau. Periksa kembali file sebelum mengimpor.');
            }
            $credentials = [];
            foreach ($result['rows'] as $row) {
                $name = $role === 'pembimbing_dudi' ? ($row['pimpinan'] ?: $row['nama_dudi']) : $row['nama'];
                $username = $this->availableUsername($name);
                $password = Str::random(16);
                $user = User::query()->create([
                    'name' => $name,
                    'username' => $username,
                    'email' => null,
                    'password' => Hash::make($password),
                    'peran' => $role,
                    'aktif' => true,
                    'sekolah_id' => $role === 'pembimbing_dudi' ? null : $schoolId,
                ]);

                if ($role === 'siswa') {
                    Siswa::query()->create([
                        'user_id' => $user->id,
                        'nis' => $row['nis'],
                        'nama' => $row['nama'],
                        'kelas' => $row['kelas'],
                        'jurusan' => $row['jurusan'],
                        'guru_id' => $row['_guru_id'],
                        'asal_sekolah' => $row['asal_sekolah'] ?: null,
                        'alamat' => $row['alamat'] ?: null,
                        'kontak' => $row['kontak'] ?: null,
                    ]);
                } elseif ($role === 'guru') {
                    Guru::query()->create(['user_id' => $user->id, 'nip' => $row['nip'] ?: null, 'nama' => $row['nama'], 'kontak' => $row['kontak'] ?: null]);
                } elseif ($role === 'orang_tua') {
                    OrangTua::query()->create([
                        'user_id' => $user->id,
                        'siswa_id' => $row['_siswa_id'],
                        'nama_ayah' => $row['nama_ayah'] ?: null,
                        'nama_ibu' => $row['nama_ibu'] ?: null,
                        'nama_wali' => $row['nama_wali'] ?: null,
                        'kontak' => $row['kontak'] ?: null,
                        'alamat' => $row['alamat'] ?: null,
                    ]);
                } else {
                    $normalized = $this->normalizeName($row['nama_dudi']);
                    $dudi = new Dudi;
                    $dudi->fill([
                        'nama_dudi' => $row['nama_dudi'],
                        'alamat' => $row['alamat'],
                        'pimpinan' => $row['pimpinan'] ?: null,
                        'bidang_usaha' => $row['bidang_usaha'] ?: null,
                        'kontak' => $row['kontak'] ?: null,
                        'jurusan' => $row['jurusan'] ?: null,
                        'kuota' => $row['kuota'] === '' ? 0 : (int) $row['kuota'],
                        'user_id' => $user->id,
                        'aktif' => true,
                    ]);
                    $dudi->forceFill([
                        'dibuat_oleh_sekolah_id' => $schoolId,
                        'nomor_identitas_usaha' => $row['nomor_identitas_usaha'] ?: null,
                        'nama_normalisasi' => $normalized,
                    ])->save();
                    $user->dudiProfiles()->attach($dudi->id);
                    DudiSekolah::query()->create([
                        'sekolah_id' => $schoolId,
                        'dudi_id' => $dudi->id,
                        'status' => 'aktif',
                        'tanggal' => now()->toDateString(),
                        'dibuat_oleh' => $schoolId,
                    ]);
                }

                $credentials[] = ['name' => $name, 'role' => User::ROLES[$role], 'username' => $username, 'password' => $password];
            }

            return $credentials;
        });
    }

    /** @param array<string, mixed> $row @param array<string, array<string, bool>> $seen @param list<array{row: int, column: string, reason: string, action: string}> $errors */
    private function validateFields(string $role, array &$row, int $schoolId, array &$seen, array &$errors): void
    {
        $line = $row['_row_number'];
        $required = match ($role) {
            'siswa' => ['nis', 'nama', 'kelas', 'jurusan'],
            'guru' => ['nama'],
            'orang_tua' => ['nis_siswa', 'nama'],
            'pembimbing_dudi' => ['nama_dudi', 'alamat'],
        };
        foreach ($required as $column) {
            if ($row[$column] === '') {
                $errors[] = $this->error($line, $column, 'Kolom wajib diisi.', 'Isi kolom ini lalu unggah kembali file.');
            }
        }
        foreach ($row as $column => $value) {
            if (str_starts_with($column, '_') || $value === '') {
                continue;
            }
            $maximum = match ($column) {
                'alamat' => 5000,
                'jurusan' => $role === 'pembimbing_dudi' ? 100 : 255,
                default => 255,
            };
            if (mb_strlen($value) > $maximum) {
                $errors[] = $this->error($line, $column, 'Nilai melebihi batas panjang kolom.', 'Persingkat nilai maksimal '.$maximum.' karakter.');
            }
        }

        if ($role === 'siswa') {
            $this->uniqueValue($row, 'nis', 'siswas', $seen, $errors);
            if ($row['jurusan'] !== '' && ! Jurusan::query()->where('sekolah_id', $schoolId)->where('aktif', true)->where('nama_jurusan', $row['jurusan'])->exists()) {
                $errors[] = $this->error($line, 'jurusan', 'Jurusan tidak ditemukan atau tidak aktif di sekolah ini.', 'Gunakan nama jurusan aktif pada sekolah ini.');
            }
            if ($row['nip_guru'] !== '') {
                $guru = Guru::query()->where('sekolah_id', $schoolId)->where('nip', $row['nip_guru'])->whereHas('user', fn ($query) => $query->where('aktif', true))->first();
                if ($guru === null) {
                    $errors[] = $this->error($line, 'nip_guru', 'Guru pembimbing tidak ditemukan di sekolah ini.', 'Gunakan NIP guru aktif dari sekolah ini atau kosongkan kolom.');
                } else {
                    $row['_guru_id'] = $guru->id;
                }
            } else {
                $row['_guru_id'] = null;
            }
        } elseif ($role === 'guru') {
            if ($row['nip'] !== '') {
                $this->uniqueValue($row, 'nip', 'gurus', $seen, $errors);
            }
        } elseif ($role === 'orang_tua') {
            $student = Siswa::query()->where('sekolah_id', $schoolId)->where('nis', $row['nis_siswa'])->first();
            if ($row['nis_siswa'] !== '' && $student === null) {
                $errors[] = $this->error($line, 'nis_siswa', 'NIS siswa tidak ditemukan di sekolah ini.', 'Gunakan NIS siswa terdaftar pada sekolah ini.');
            } elseif ($student !== null) {
                $row['_siswa_id'] = $student->id;
                if (OrangTua::query()->where('siswa_id', $student->id)->whereNotNull('user_id')->exists()) {
                    $errors[] = $this->error($line, 'nis_siswa', 'Siswa sudah terhubung ke akun orang tua.', 'Periksa akun orang tua yang sudah ada sebelum mengimpor.');
                }
            }
            $this->uniqueValue($row, 'nis_siswa', 'orang_tuas', $seen, $errors, false);
        } else {
            $row['_nama_normalisasi'] = $this->normalizeName($row['nama_dudi']);
            if ($row['nomor_identitas_usaha'] !== '' && Dudi::query()->where('nomor_identitas_usaha', $row['nomor_identitas_usaha'])->exists()) {
                $errors[] = $this->error($line, 'nomor_identitas_usaha', 'DUDI dengan nomor identitas usaha ini sudah terdaftar.', 'Gunakan menu Mitra DUDI untuk menjalin kemitraan.');
            }
            if ($row['_nama_normalisasi'] !== '' && $this->dudiNameExists($row['_nama_normalisasi'])) {
                $errors[] = $this->error($line, 'nama_dudi', 'DUDI dengan nama serupa sudah terdaftar.', 'Gunakan menu Mitra DUDI untuk menjalin kemitraan.');
            }
            foreach (['nomor_identitas_usaha' => 'identitas', '_nama_normalisasi' => 'nama'] as $column => $key) {
                $value = $row[$column];
                if ($value !== '' && isset($seen['dudi'][$key.':'.$value])) {
                    $errors[] = $this->error($line, $column === '_nama_normalisasi' ? 'nama_dudi' : $column, 'DUDI yang sama muncul lebih dari satu kali di file.', 'Sisakan satu baris untuk profil DUDI tersebut.');
                }
                if ($value !== '') {
                    $seen['dudi'][$key.':'.$value] = true;
                }
            }
            if ($row['kuota'] !== '' && (! ctype_digit($row['kuota']) || (int) $row['kuota'] > 100000)) {
                $errors[] = $this->error($line, 'kuota', 'Kuota harus berupa bilangan bulat antara 0 sampai 100000.', 'Masukkan angka bulat yang valid.');
            }
        }
    }

    /** @param array<string, mixed> $row @param array<string, array<string, bool>> $seen @param list<array{row: int, column: string, reason: string, action: string}> $errors */
    private function uniqueValue(array $row, string $column, string $table, array &$seen, array &$errors, bool $checkDatabase = true): void
    {
        $value = $row[$column];
        if ($value === '') {
            return;
        }
        $key = $table.':'.$value;
        if (isset($seen[$key])) {
            $errors[] = $this->error($row['_row_number'], $column, 'Nilai ini muncul lebih dari satu kali di file.', 'Gunakan nilai yang berbeda pada setiap baris.');
        }
        $seen[$key] = true;
        $exists = match ($table) {
            'siswas' => Siswa::query()->where('nis', $value)->exists(),
            'gurus' => Guru::query()->where('nip', $value)->exists(),
            default => false,
        };
        if ($checkDatabase && $exists) {
            $errors[] = $this->error($row['_row_number'], $column, 'Nilai ini sudah digunakan.', 'Periksa data yang sudah terdaftar sebelum mengimpor.');
        }
    }

    private function normalizeName(string $name): string
    {
        $normalized = mb_strtolower($name);
        $normalized = preg_replace('/[^\pL\pN\s]/u', '', $normalized) ?? '';
        $normalized = preg_replace('/\s+/u', ' ', trim($normalized)) ?? '';

        return preg_replace('/^(pt|cv)\s+/u', '', $normalized) ?? $normalized;
    }

    private function dudiNameExists(string $normalizedName): bool
    {
        if (Dudi::query()->where('nama_normalisasi', $normalizedName)->exists()) {
            return true;
        }

        return Dudi::query()->whereNull('nama_normalisasi')->get(['nama_dudi'])
            ->contains(fn (Dudi $dudi): bool => $this->normalizeName($dudi->nama_dudi) === $normalizedName);
    }

    private function availableUsername(string $name): string
    {
        $base = Str::of($name)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '.')->trim('.')->limit(80, '')->toString();
        $base = $base !== '' ? $base : 'akun';
        $username = $base;
        while (User::query()->where('username', $username)->exists()) {
            $username = $base.'.'.Str::lower(Str::random(6));
        }

        return $username;
    }

    /** @return array{row: int, column: string, reason: string, action: string} */
    private function error(int $row, string $column, string $reason, string $action): array
    {
        return compact('row', 'column', 'reason', 'action');
    }
}

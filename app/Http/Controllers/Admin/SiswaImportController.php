<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Support\ExcelRows;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiswaImportController extends Controller
{
    public function index(): View
    {
        return view('admin.impor-siswa');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(static function (): void {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['nis', 'nama', 'kelas', 'jurusan', 'asal_sekolah', 'alamat', 'kontak'], ';', '"', '');
            fclose($file);
        }, 'template-impor-siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, ExcelRows $excelRows): RedirectResponse
    {
        $data = $request->validate([
            'file_siswa' => ['required', 'file', 'max:10240', 'extensions:xlsx,csv'],
        ]);
        try {
            $rows = $excelRows->read($data['file_siswa']);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['file_siswa' => $exception->getMessage()]);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['file_siswa' => 'File tidak berisi baris data siswa.']);
        }

        $prepared = [];
        $errors = [];
        $seenNis = [];
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $nis = $this->value($row, ['nis', 'nisn']);
            $student = [
                'nis' => $nis,
                'nama' => $this->value($row, ['nama', 'nama_siswa']),
                'kelas' => $this->value($row, ['kelas']),
                'jurusan' => $this->value($row, ['jurusan', 'konsentrasi_keahlian']),
                'asal_sekolah' => $this->value($row, ['asal_sekolah', 'sekolah_asal', 'sekolah']),
                'alamat' => $this->value($row, ['alamat']),
                'kontak' => $this->value($row, ['kontak', 'no_wa']),
                'line' => $line,
            ];
            foreach (['nis', 'nama', 'kelas', 'jurusan'] as $field) {
                if ($student[$field] === '') {
                    $errors["baris_{$line}"][] = "Baris {$line}: kolom {$field} wajib diisi.";
                }
            }
            foreach (['nis' => 20, 'nama' => 255, 'kelas' => 100, 'jurusan' => 100, 'asal_sekolah' => 255, 'kontak' => 255] as $field => $maximum) {
                if (mb_strlen($student[$field]) > $maximum) {
                    $errors["baris_{$line}"][] = "Baris {$line}: kolom {$field} maksimal {$maximum} karakter.";
                }
            }
            if ($nis !== '' && isset($seenNis[$nis])) {
                $errors["baris_{$line}"][] = "Baris {$line}: NIS muncul lebih dari satu kali di file.";
            }
            if ($nis !== '') {
                $seenNis[$nis] = true;
            }
            $prepared[] = $student;
        }

        $existing = Siswa::query()->whereIn('nis', array_filter(array_column($prepared, 'nis')))->get(['nis', 'user_id'])->keyBy('nis');
        foreach ($prepared as $student) {
            if ($existing->get($student['nis'])?->user_id !== null) {
                $errors["baris_{$student['line']}"][] = "Baris {$student['line']}: NIS sudah terhubung ke akun siswa.";
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($prepared): void {
            foreach ($prepared as $student) {
                $profile = Siswa::query()->where('nis', $student['nis'])->lockForUpdate()->first();
                if ($profile?->user_id !== null) {
                    throw ValidationException::withMessages([
                        "baris_{$student['line']}" => "Baris {$student['line']}: NIS sudah ditautkan ke akun saat impor berlangsung.",
                    ]);
                }
                $attributes = [
                    'nama' => $student['nama'],
                    'kelas' => $student['kelas'],
                    'jurusan' => $student['jurusan'],
                    'asal_sekolah' => $student['asal_sekolah'] ?: null,
                    'alamat' => $student['alamat'] ?: null,
                    'kontak' => $student['kontak'] ?: null,
                ];
                if ($profile === null) {
                    $profile = Siswa::query()->create(['nis' => $student['nis'], 'user_id' => null] + $attributes);
                } else {
                    $profile->update($attributes);
                }
            }
        });

        return to_route('admin.manajemen-siswa')->with('status', 'Impor berhasil. '.count($prepared).' data siswa tersimpan. Penempatan dapat diatur melalui fitur Manajemen Siswa & Penempatan.');
    }

    private function value(array $row, array $aliases): string
    {
        foreach ($aliases as $alias) {
            if (isset($row[$alias]) && trim($row[$alias]) !== '') {
                return trim($row[$alias]);
            }
        }

        return '';
    }
}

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
        $spreadsheet = $this->createTemplateXlsx();

        return response()->streamDownload(static function () use ($spreadsheet): void {
            echo $spreadsheet;
        }, 'template-impor-siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Length' => (string) strlen($spreadsheet),
        ]);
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

    private function createTemplateXlsx(): string
    {
        $headers = ['nis', 'nama', 'kelas', 'jurusan', 'asal_sekolah', 'alamat', 'kontak'];
        $cells = [];
        foreach ($headers as $index => $header) {
            $column = $this->excelColumn($index + 1);
            $cells[] = '<c r="'.$column.'1" s="1" t="inlineStr"><is><t>'.$header.'</t></is></c>';
        }

        $files = [];
        $files['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';
        $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';
        $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="Data Siswa" sheetId="1" r:id="rId1"/></sheets>
</workbook>';
        $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';
        $files['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="2">
<font><sz val="11"/><name val="Calibri"/></font>
<font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>
</fonts>
<fills count="3">
<fill><patternFill patternType="none"/></fill>
<fill><patternFill patternType="gray125"/></fill>
<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/><bgColor indexed="64"/></patternFill></fill>
</fills>
<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
<cellXfs count="2">
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
<xf numFmtId="49" fontId="1" fillId="2" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"><alignment horizontal="center" vertical="center"/></xf>
</cellXfs>
<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>
</styleSheet>';
        $files['xl/worksheets/sheet1.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2" sqref="A2"/></sheetView></sheetViews>
<cols>
<col min="1" max="1" width="18" customWidth="1"/>
<col min="2" max="2" width="26" customWidth="1"/>
<col min="3" max="4" width="18" customWidth="1"/>
<col min="5" max="5" width="24" customWidth="1"/>
<col min="6" max="7" width="28" customWidth="1"/>
</cols>
<sheetData><row r="1" ht="22" customHeight="1">'.implode('', $cells).'</row></sheetData>
<autoFilter ref="A1:G1001"/>
</worksheet>';

        return $this->createZip($files);
    }

    /** @param array<string, string> $files */
    private function createZip(array $files): string
    {
        $localRecords = '';
        $centralRecords = '';
        $offset = 0;

        foreach ($files as $name => $contents) {
            $crc = crc32($contents);
            $size = strlen($contents);
            $nameSize = strlen($name);
            $localRecords .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, 0, 0, $crc, $size, $size, $nameSize, 0)
                .$name
                .$contents;
            $centralRecords .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 0, 0, 0, $crc, $size, $size, $nameSize, 0, 0, 0, 0, 0, $offset);
            $centralRecords .= $name;
            $offset += strlen($localRecords) - $offset;
        }

        $localSize = strlen($localRecords);
        $centralSize = strlen($centralRecords);
        $end = pack('VvvvvVVv', 0x06054B50, 0, 0, count($files), count($files), $centralSize, $localSize, 0);

        return $localRecords.$centralRecords.$end;
    }

    private function excelColumn(int $number): string
    {
        $column = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $column = chr(65 + $remainder).$column;
            $number = intdiv($number - 1, 26);
        }

        return $column;
    }
}

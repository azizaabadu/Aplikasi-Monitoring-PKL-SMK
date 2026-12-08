<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountImportService;
use App\Support\ExcelRows;
use App\Support\TenantContext;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use JsonException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountImportController extends Controller
{
    public function index(Request $request): View
    {
        $preview = $request->session()->get('admin_account_import_preview');
        if (! is_array($preview) || ($preview['user_id'] ?? null) !== $request->user()->id || ($preview['school_id'] ?? null) !== app(TenantContext::class)->sekolahId()) {
            $preview = null;
        }

        return view('admin.accounts.import', [
            'roles' => AccountImportService::ROLES,
            'roleLabels' => User::ROLES,
            'columns' => AccountImportService::COLUMNS,
            'preview' => $preview,
            'credentialsAvailable' => $request->session()->has('admin_account_import_credentials'),
        ]);
    }

    public function template(string $role, string $format): StreamedResponse
    {
        abort_unless(in_array($role, AccountImportService::ROLES, true) && in_array($format, ['csv', 'xlsx'], true), 404);
        $columns = AccountImportService::COLUMNS[$role];
        $filename = "template-akun-{$role}.{$format}";

        if ($format === 'csv') {
            return response()->streamDownload(static function () use ($columns): void {
                $output = fopen('php://output', 'wb');
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, $columns, ';', '"', '');
                fclose($output);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->streamDownload(static function () use ($columns): void {
            $path = tempnam(sys_get_temp_dir(), 'account-template-');
            if ($path === false) {
                abort(500);
            }
            try {
                $zip = new \ZipArchive;
                if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
                    abort(500);
                }
                $sheetCells = '';
                foreach ($columns as $index => $column) {
                    $letter = self::columnLetter($index + 1);
                    $escaped = htmlspecialchars($column, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                    $sheetCells .= '<c r="'.$letter.'1" t="inlineStr"><is><t>'.$escaped.'</t></is></c>';
                }
                $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
                $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
                $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Template" sheetId="1" r:id="rId1"/></sheets></workbook>');
                $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
                $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1">'.$sheetCells.'</row></sheetData></worksheet>');
                $zip->close();
                readfile($path);
            } finally {
                @unlink($path);
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function preview(Request $request, ExcelRows $excelRows, AccountImportService $service): RedirectResponse
    {
        $data = $request->validate([
            'peran' => ['required', Rule::in(AccountImportService::ROLES)],
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv', 'extensions:xlsx,csv'],
        ]);
        if ($request->session()->has('admin_account_import_credentials')) {
            return back()->with('error', 'Unduh kredensial impor sebelumnya sebelum memulai impor baru.');
        }

        try {
            $rows = $excelRows->read($data['file']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()])->withInput(['peran' => $data['peran']]);
        }

        $schoolId = app(TenantContext::class)->sekolahId();
        abort_if($schoolId === null, 403);
        $result = $service->validate($data['peran'], $rows, $schoolId);
        $errorsByRow = [];
        foreach ($result['errors'] as $error) {
            $errorsByRow[$error['row']][] = $error;
        }
        $previewRows = array_map(static function (array $row) use ($errorsByRow): array {
            $line = (int) $row['_row_number'];

            return ['row' => $line, 'values' => $row, 'errors' => $errorsByRow[$line] ?? []];
        }, $result['rows']);
        if ($previewRows === [] && $result['errors'] !== []) {
            $previewRows[] = ['row' => 1, 'values' => [], 'errors' => $result['errors']];
        }

        $payload = [
            'token' => Str::random(48),
            'user_id' => $request->user()->id,
            'school_id' => $schoolId,
            'role' => $data['peran'],
            'rows' => $rows,
            'preview_rows' => $previewRows,
            'errors' => $result['errors'],
            'created_at' => now()->timestamp,
        ];
        $request->session()->put('admin_account_import_preview', $payload);

        return to_route('admin.accounts.import')->with('status', $result['errors'] === []
            ? 'Semua baris valid. Periksa pratinjau sebelum menyimpan.'
            : 'Ada baris yang perlu diperbaiki. Tidak ada data yang disimpan.');
    }

    public function store(Request $request, AccountImportService $service): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:48']]);
        $preview = $request->session()->get('admin_account_import_preview');
        $schoolId = app(TenantContext::class)->sekolahId();
        if (! is_array($preview)
            || ! hash_equals((string) ($preview['token'] ?? ''), $data['token'])
            || ($preview['user_id'] ?? null) !== $request->user()->id
            || ($preview['school_id'] ?? null) !== $schoolId
            || now()->timestamp - (int) ($preview['created_at'] ?? 0) > 1800) {
            $request->session()->forget('admin_account_import_preview');

            return to_route('admin.accounts.import')->with('error', 'Pratinjau sudah kedaluwarsa. Unggah file kembali.');
        }
        if (($preview['errors'] ?? []) !== []) {
            return to_route('admin.accounts.import')->with('error', 'Perbaiki semua baris yang ditandai sebelum menyimpan.');
        }

        try {
            $credentials = $service->import($preview['role'], $preview['rows'], $schoolId);
        } catch (RuntimeException) {
            $request->session()->forget('admin_account_import_preview');

            return to_route('admin.accounts.import')->with('error', 'Data berubah sejak pratinjau. Unggah dan validasi file kembali.');
        }

        $request->session()->forget('admin_account_import_preview');
        $request->session()->put('admin_account_import_credentials', Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)));

        return to_route('admin.accounts.import')->with('status', 'Impor berhasil. Unduh kredensial sekarang; file hanya tersedia satu kali.');
    }

    public function credentials(Request $request): StreamedResponse|RedirectResponse
    {
        $payload = $request->session()->pull('admin_account_import_credentials');
        if (! is_string($payload)) {
            return to_route('admin.accounts.import')->with('error', 'Kredensial sudah diunduh atau tidak tersedia.');
        }
        try {
            $credentials = json_decode(Crypt::decryptString($payload), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return to_route('admin.accounts.import')->with('error', 'Data kredensial tidak dapat dibaca.');
        }
        if (! is_array($credentials)) {
            return to_route('admin.accounts.import')->with('error', 'Data kredensial tidak valid.');
        }

        return response()->streamDownload(static function () use ($credentials): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['nama', 'peran', 'username', 'password'], ';', '"', '');
            foreach ($credentials as $credential) {
                fputcsv($output, array_map(self::spreadsheetSafe(...), $credential), ';', '"', '');
            }
            fclose($output);
        }, 'kredensial-akun.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function spreadsheetSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    private static function columnLetter(int $number): string
    {
        $letter = '';
        while ($number > 0) {
            $number--;
            $letter = chr(65 + ($number % 26)).$letter;
            $number = intdiv($number, 26);
        }

        return $letter;
    }
}

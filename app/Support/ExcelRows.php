<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;

class ExcelRows
{
    private const SPREADSHEET_NAMESPACE = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const RELATIONSHIP_NAMESPACE = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * @return array<int, array<string, string>>
     */
    public function read(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        return match ($extension) {
            'csv' => $this->readCsv($path),
            'xlsx' => $this->readXlsx($path),
            default => throw new RuntimeException('Gunakan file .xlsx atau .csv yang diekspor dari Excel.'),
        };
    }

    /** @return array<int, array<string, string>> */
    private function readCsv(string|false $path): array
    {
        if ($path === false || ($handle = fopen($path, 'rb')) === false) {
            throw new RuntimeException('File Excel tidak dapat dibaca.');
        }
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }
        $delimiter = $this->detectDelimiter($firstLine);
        rewind($handle);
        $headers = fgetcsv($handle, null, $delimiter, '"', '');
        if (! is_array($headers)) {
            fclose($handle);

            return [];
        }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];
        $normalizedHeaders = $this->normalizeHeaders($headers);
        $rows = [];
        $headerEnd = ftell($handle);
        rewind($handle);
        $headerContents = stream_get_contents($handle, $headerEnd === false ? 0 : $headerEnd);
        $lineNumber = substr_count((string) $headerContents, "\n") + 1;
        fseek($handle, $headerEnd ?: 0);
        while (true) {
            $recordStart = ftell($handle);
            $values = fgetcsv($handle, null, $delimiter, '"', '');
            if ($values === false) {
                break;
            }
            $recordEnd = ftell($handle);
            $recordLength = ($recordStart !== false && $recordEnd !== false) ? $recordEnd - $recordStart : 0;
            fseek($handle, $recordStart ?: 0);
            $recordContents = stream_get_contents($handle, $recordLength);
            fseek($handle, $recordEnd ?: 0);
            if (count(array_filter($values, fn (mixed $value): bool => trim((string) $value) !== '')) === 0) {
                $lineNumber += max(1, substr_count((string) $recordContents, "\n"));

                continue;
            }
            $rows[] = array_merge($this->combineRow($normalizedHeaders, $values), ['_row_number' => (string) $lineNumber]);
            $lineNumber += max(1, substr_count((string) $recordContents, "\n"));
            if (count($rows) > 1000) {
                fclose($handle);
                throw new RuntimeException('Maksimal 1.000 baris data dapat diimpor dalam satu file.');
            }
        }
        fclose($handle);

        return $rows;
    }

    /** @return array<int, array<string, string>> */
    private function readXlsx(string|false $path): array
    {
        if ($path === false || ($contents = file_get_contents($path)) === false || ! str_starts_with($contents, "PK\x03\x04")) {
            throw new RuntimeException('File .xlsx tidak valid atau tidak dapat dibaca.');
        }
        $entries = $this->zipEntries($contents);
        $workbook = $this->loadXml($this->xmlEntry($contents, $entries, 'xl/workbook.xml'));
        $relationships = $this->loadXml($this->xmlEntry($contents, $entries, 'xl/_rels/workbook.xml.rels'));
        $workbook->registerXPathNamespace('x', self::SPREADSHEET_NAMESPACE);
        $relationships->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
        $firstSheet = $workbook->xpath('/x:workbook/x:sheets/x:sheet')[0] ?? null;
        if (! $firstSheet instanceof SimpleXMLElement) {
            throw new RuntimeException('File Excel tidak memiliki lembar kerja.');
        }
        $relationshipId = (string) $firstSheet->attributes(self::RELATIONSHIP_NAMESPACE)['id'];
        $target = null;
        foreach ($relationships->xpath('/r:Relationships/r:Relationship') ?: [] as $relationship) {
            if ((string) $relationship['Id'] === $relationshipId) {
                $target = (string) $relationship['Target'];
                break;
            }
        }
        if ($target === null || str_contains($target, '..')) {
            throw new RuntimeException('Lembar pertama pada file Excel tidak dapat ditemukan.');
        }
        $sheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.ltrim($target, '/');
        $sheet = $this->loadXml($this->xmlEntry($contents, $entries, $sheetPath));
        $sheet->registerXPathNamespace('x', self::SPREADSHEET_NAMESPACE);
        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $sharedXml = $this->loadXml($this->xmlEntry($contents, $entries, 'xl/sharedStrings.xml'));
            $sharedXml->registerXPathNamespace('x', self::SPREADSHEET_NAMESPACE);
            foreach ($sharedXml->xpath('/x:sst/x:si') ?: [] as $item) {
                $item->registerXPathNamespace('x', self::SPREADSHEET_NAMESPACE);
                $sharedStrings[] = implode('', array_map(
                    static fn (SimpleXMLElement $text): string => (string) $text,
                    $item->xpath('.//x:t') ?: [],
                ));
            }
        }
        $sheetRows = $sheet->xpath('/x:worksheet/x:sheetData/x:row') ?: [];
        if ($sheetRows === []) {
            return [];
        }
        $headerCells = $this->cellsForRow($sheetRows[0], $sharedStrings);
        ksort($headerCells);
        $headers = $this->normalizeHeaders(array_values($headerCells));
        $rows = [];
        foreach (array_slice($sheetRows, 1) as $sheetRow) {
            $values = $this->cellsForRow($sheetRow, $sharedStrings);
            ksort($values);
            if (count(array_filter($values, fn (mixed $value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }
            $rows[] = array_merge($this->combineRow($headers, array_values($values)), ['_row_number' => (string) ($sheetRow['r'] ?: count($rows) + 2)]);
            if (count($rows) > 1000) {
                throw new RuntimeException('Maksimal 1.000 baris data dapat diimpor dalam satu file.');
            }
        }

        return $rows;
    }

    /** @return array<string, array{method: int, compressed: int, uncompressed: int, offset: int}> */
    private function zipEntries(string $contents): array
    {
        $directoryOffset = strrpos($contents, "PK\x05\x06");
        if ($directoryOffset === false || strlen($contents) < $directoryOffset + 22) {
            throw new RuntimeException('Struktur file Excel tidak dikenali.');
        }
        $end = unpack('vdisk/vstart/ventries_disk/ventries/Vsize/Voffset/vcomment', substr($contents, $directoryOffset + 4, 18));
        $cursor = (int) $end['offset'];
        $entries = [];
        for ($index = 0; $index < (int) $end['entries']; $index++) {
            $header = unpack('Vsignature/vmade/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vname/vextra/vcomment/vdisk/vinternal/Vexternal/Voffset', substr($contents, $cursor, 46));
            if (($header['signature'] ?? 0) !== 0x02014B50) {
                throw new RuntimeException('Isi file Excel rusak.');
            }
            $name = substr($contents, $cursor + 46, (int) $header['name']);
            if ((int) $header['uncompressed'] > 10_000_000) {
                throw new RuntimeException('Isi lembar Excel terlalu besar untuk diproses.');
            }
            $entries[$name] = [
                'method' => (int) $header['method'],
                'compressed' => (int) $header['compressed'],
                'uncompressed' => (int) $header['uncompressed'],
                'offset' => (int) $header['offset'],
            ];
            $cursor += 46 + (int) $header['name'] + (int) $header['extra'] + (int) $header['comment'];
        }

        return $entries;
    }

    /** @param array<string, array{method: int, compressed: int, uncompressed: int, offset: int}> $entries */
    private function xmlEntry(string $contents, array $entries, string $name): string
    {
        if (! isset($entries[$name])) {
            throw new RuntimeException('File Excel tidak memiliki data lembar yang diperlukan.');
        }
        $entry = $entries[$name];
        $header = unpack('Vsignature/vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vname/vextra', substr($contents, $entry['offset'], 30));
        if (($header['signature'] ?? 0) !== 0x04034B50) {
            throw new RuntimeException('Isi file Excel rusak.');
        }
        $dataOffset = $entry['offset'] + 30 + (int) $header['name'] + (int) $header['extra'];
        $compressedData = substr($contents, $dataOffset, $entry['compressed']);
        $xml = match ($entry['method']) {
            0 => $compressedData,
            8 => gzinflate($compressedData),
            default => false,
        };
        if (! is_string($xml) || strlen($xml) > 10_000_000) {
            throw new RuntimeException('Kompresi lembar Excel tidak didukung atau isi file terlalu besar.');
        }

        return $xml;
    }

    private function loadXml(string $xml): SimpleXMLElement
    {
        $parsed = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOBLANKS);
        if (! $parsed instanceof SimpleXMLElement) {
            throw new RuntimeException('Format XML di dalam file Excel tidak valid.');
        }

        return $parsed;
    }

    /** @param array<int, string> $sharedStrings @return array<int, string> */
    private function cellsForRow(SimpleXMLElement $row, array $sharedStrings): array
    {
        $row->registerXPathNamespace('x', self::SPREADSHEET_NAMESPACE);
        $values = [];
        foreach ($row->xpath('./x:c') ?: [] as $cell) {
            $cell->registerXPathNamespace('x', self::SPREADSHEET_NAMESPACE);
            preg_match('/^([A-Z]+)/', (string) $cell['r'], $match);
            $column = $this->columnIndex($match[1] ?? 'A');
            $type = (string) $cell['t'];
            $raw = (string) ($cell->xpath('./x:v')[0] ?? '');
            if ($type === 's') {
                $raw = $sharedStrings[(int) $raw] ?? '';
            } elseif ($type === 'inlineStr') {
                $raw = implode('', array_map(static fn (SimpleXMLElement $text): string => (string) $text, $cell->xpath('.//x:t') ?: []));
            }
            $values[$column] = trim($raw);
        }

        $lastColumn = $values === [] ? 0 : max(array_keys($values));
        for ($column = 1; $column <= $lastColumn; $column++) {
            $values[$column] ??= '';
        }
        ksort($values);

        return $values;
    }

    private function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index;
    }

    private function detectDelimiter(string $line): string
    {
        $counts = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($counts);

        return (string) array_key_first($counts);
    }

    /** @param array<int, string|null> $headers @return array<int, string> */
    private function normalizeHeaders(array $headers): array
    {
        return array_map(static fn (?string $header): string => Str::of((string) $header)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->toString(), $headers);
    }

    /** @param array<int, string> $headers @param array<int, mixed> $values @return array<string, string> */
    private function combineRow(array $headers, array $values): array
    {
        $row = [];
        foreach ($headers as $index => $header) {
            if ($header !== '') {
                $row[$header] = trim((string) ($values[$index] ?? ''));
            }
        }

        return $row;
    }
}

<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class PdfReport
{
    /**
     * @param  array<int, string>  $lines
     */
    public function download(string $title, array $lines, string $filename): StreamedResponse
    {
        $contentLines = array_merge(
            [$title, 'Tahun Ajaran: '.config('app.academic_year'), 'Dicetak: '.now()->translatedFormat('d F Y H:i'), str_repeat('-', 86)],
            $lines === [] ? ['Tidak ada data untuk ditampilkan.'] : $lines,
        );
        $wrappedLines = [];

        foreach ($contentLines as $line) {
            $wrappedLines = array_merge($wrappedLines, explode("\n", wordwrap($line, 92, "\n", true)));
        }

        $pages = array_chunk($wrappedLines, 52);
        if ($pages === []) {
            $pages = [['Tidak ada data untuk ditampilkan.']];
        }

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pageReferences = [];

        foreach ($pages as $index => $pageLines) {
            $pageObject = 4 + ($index * 2);
            $contentObject = $pageObject + 1;
            $pageReferences[] = $pageObject.' 0 R';

            $stream = "BT\n/F1 10 Tf\n42 800 Td\n13 TL\n";
            foreach ($pageLines as $line) {
                $stream .= '('.$this->escapeText($line).") Tj\nT*\n";
            }
            $stream .= 'ET';

            $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentObject.' 0 R >>';
            $objects[$contentObject] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pages).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($number = 1; $number <= count($objects); $number++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf;
            },
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function escapeText(string $text): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        $text = $encoded === false ? $text : $encoded;
        $text = preg_replace('/[\x00-\x1F\x7F]/', ' ', $text) ?? $text;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}

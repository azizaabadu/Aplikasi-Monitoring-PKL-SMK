<?php

namespace App\Exports;

use Illuminate\Support\Collection;

class RekapNilaiExport
{
    public function __construct(
        protected Collection $rekapData,
        protected Collection $komponenHeaders,
        protected string $namaPeriode,
        protected string $namaJurusan
    ) {}

    public function headings(): array
    {
        $headers = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Jurusan', 'Mitra DUDI', 'Guru Pembimbing'];

        foreach ($this->komponenHeaders as $kh) {
            $headers[] = $kh->nama . ' (' . $kh->bobot . '%)';
        }

        $headers[] = 'Nilai Akhir Berbobot';
        $headers[] = 'Status Nilai';

        return $headers;
    }

    public function array(): array
    {
        $rows = [];
        $no = 1;

        foreach ($this->rekapData as $row) {
            $p = $row['penempatan'];
            $line = [
                $no++,
                $p->nis ?? '-',
                $p->nama_siswa ?? '-',
                $p->kelas ?? '-',
                $p->nama_jurusan ?? '-',
                $p->nama_mitra ?? '-',
                $p->nama_guru ?? '-',
            ];

            foreach ($this->komponenHeaders as $kh) {
                $item = $row['rincian'][$kh->id] ?? null;
                $line[] = ($item && $item['nilai'] !== null) ? round((float) $item['nilai'], 2) : '-';
            }

            $line[] = $row['nilai_akhir'] !== null ? round((float) $row['nilai_akhir'], 2) : '-';
            $line[] = $row['dirilis']
                ? 'Dirilis'
                : ($row['terkunci'] ? 'Terkunci' : ($row['lengkap'] ? 'Siap Kunci' : $row['komponen_terisi'] . '/' . $row['jumlah_komponen'] . ' Komponen'));

            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * Menghasilkan file Excel SpreadsheetML (.xls) native yang terbuka rapi di Microsoft Excel
     * apabila paket maatwebsite/excel tidak terpasang.
     */
    public function toSpreadsheetXml(): string
    {
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $xml  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?mso-application progid=\"Excel.Sheet\"?>\n";
        $xml .= "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\"\n";
        $xml .= " xmlns:o=\"urn:schemas-microsoft-com:office:office\"\n";
        $xml .= " xmlns:x=\"urn:schemas-microsoft-com:office:excel\"\n";
        $xml .= " xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
        $xml .= " <Styles>\n";
        $xml .= "  <Style ss:ID=\"Title\"><Font ss:Bold=\"1\" ss:Size=\"13\" ss:Color=\"#0F1E38\"/></Style>\n";
        $xml .= "  <Style ss:ID=\"Sub\"><Font ss:Size=\"10\" ss:Color=\"#475569\"/></Style>\n";
        $xml .= "  <Style ss:ID=\"Header\"><Font ss:Bold=\"1\" ss:Color=\"#FFFFFF\"/><Interior ss:Color=\"#0F1E38\" ss:Pattern=\"Solid\"/><Alignment ss:Horizontal=\"Center\" ss:Vertical=\"Center\" ss:WrapText=\"1\"/></Style>\n";
        $xml .= "  <Style ss:ID=\"Num\"><NumberFormat ss:Format=\"0.00\"/><Alignment ss:Horizontal=\"Right\"/></Style>\n";
        $xml .= "  <Style ss:ID=\"Final\"><Font ss:Bold=\"1\" ss:Color=\"#0369A1\"/><NumberFormat ss:Format=\"0.00\"/><Alignment ss:Horizontal=\"Right\"/></Style>\n";
        $xml .= " </Styles>\n";
        $xml .= " <Worksheet ss:Name=\"Rekap Nilai PKL\">\n  <Table>\n";

        $xml .= "   <Row><Cell ss:StyleID=\"Title\"><Data ss:Type=\"String\">REKAPITULASI NILAI AKHIR PKL</Data></Cell></Row>\n";
        $xml .= "   <Row><Cell ss:StyleID=\"Sub\"><Data ss:Type=\"String\">Periode: " . $esc($this->namaPeriode) . " | Jurusan: " . $esc($this->namaJurusan) . "</Data></Cell></Row>\n";
        $xml .= "   <Row></Row>\n";

        $xml .= "   <Row>\n";
        foreach ($this->headings() as $h) {
            $xml .= "    <Cell ss:StyleID=\"Header\"><Data ss:Type=\"String\">" . $esc($h) . "</Data></Cell>\n";
        }
        $xml .= "   </Row>\n";

        $kompCount = $this->komponenHeaders->count();
        foreach ($this->array() as $row) {
            $xml .= "   <Row>\n";
            foreach ($row as $idx => $cell) {
                if (is_numeric($cell) && $idx > 0) {
                    $style = ($idx === 7 + $kompCount) ? 'Final' : 'Num';
                    $xml .= "    <Cell ss:StyleID=\"{$style}\"><Data ss:Type=\"Number\">{$cell}</Data></Cell>\n";
                } else {
                    $type = is_numeric($cell) ? 'Number' : 'String';
                    $xml .= "    <Cell><Data ss:Type=\"{$type}\">" . $esc($cell) . "</Data></Cell>\n";
                }
            }
            $xml .= "   </Row>\n";
        }

        $xml .= "  </Table>\n </Worksheet>\n</Workbook>";

        return $xml;
    }
}

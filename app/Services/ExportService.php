<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Export ringan: CSV dan XLSX tanpa dependensi eksternal.
 * XLSX dibuat langsung sebagai Office Open XML (SpreadsheetML) di dalam ZIP.
 * Semua paket openspout yang tersedia untuk PHP 8.3 terkena security advisory
 * pada pembaca file, jadi penulisan XLSX dilakukan sendiri di sini.
 */
class ExportService
{
    public function csv(string $namaFile, array $header, array $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $baris) {
            $keluaran = fopen('php://output', 'w');
            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, $header, ';');
            foreach ($baris as $item) {
                fputcsv($keluaran, array_map(fn ($v) => $this->teksSel($v), $item), ';');
            }
            fclose($keluaran);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function xlsx(string $namaFile, string $judul, array $header, array $baris): StreamedResponse
    {
        $biner = $this->buatXlsx($judul, $header, $baris);

        return response()->streamDownload(
            fn () => print $biner,
            $namaFile,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function teksSel(mixed $nilai): string
    {
        return is_scalar($nilai) ? (string) $nilai : '';
    }

    private function kolom(int $indeks): string
    {
        $huruf = '';
        $indeks++;
        while ($indeks > 0) {
            $sisa = ($indeks - 1) % 26;
            $huruf = chr(65 + $sisa).$huruf;
            $indeks = (int) (($indeks - $sisa - 1) / 26);
        }

        return $huruf;
    }

    private function buatXlsx(string $judul, array $header, array $baris): string
    {
        $semua = array_merge([$header], array_map(fn ($barisItem) => array_map(fn ($v) => $this->teksSel($v), $barisItem), $baris));

        $xmlLembar = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>';

        foreach ($semua as $indeksBaris => $sel) {
            $nomorBaris = $indeksBaris + 1;
            $xmlLembar .= '<row r="'.$nomorBaris.'">';
            foreach (array_values($sel) as $indeksKolom => $nilai) {
                $referensi = $this->kolom($indeksKolom).$nomorBaris;
                $gaya = $indeksBaris === 0 ? ' s="1"' : '';
                $xmlLembar .= '<c r="'.$referensi.'" t="inlineStr"'.$gaya.'><is><t xml:space="preserve">'
                    .htmlspecialchars($nilai, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
            $xmlLembar .= '</row>';
        }

        $xmlLembar .= '</sheetData></worksheet>';

        $file = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.htmlspecialchars(mb_substr($judul, 0, 28), ENT_XML1, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets>'
                .'</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
                .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FF065F46"/><bgColor indexed="64"/></patternFill></fill></fills>'
                .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
                .'</styleSheet>',
            'xl/worksheets/sheet1.xml' => $xmlLembar,
        ];

        $sementara = tempnam(sys_get_temp_dir(), 'sikap-xlsx-');
        $zip = new ZipArchive();
        $zip->open($sementara, ZipArchive::OVERWRITE);
        foreach ($file as $nama => $isi) {
            $zip->addFromString($nama, $isi);
        }
        $zip->close();

        $biner = (string) file_get_contents($sementara);
        @unlink($sementara);

        return $biner;
    }
}

<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as PenulisXlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV dan XLSX.
 * XLSX dibuat dengan PhpSpreadsheet (butuh ext-zip, ext-gd, ext-dom, ext-xml,
 * ext-mbstring yang tersedia di PHP 8.5 cPanel).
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

    private function nilaiSel(mixed $nilai): string|int|float
    {
        return match (true) {
            is_int($nilai), is_float($nilai) => $nilai,
            is_bool($nilai) => $nilai ? 1 : 0,
            is_scalar($nilai) => (string) $nilai,
            default => '',
        };
    }

    private function buatXlsx(string $judul, array $header, array $baris): string
    {
        $spreadsheet = new Spreadsheet();
        $lembar = $spreadsheet->getActiveSheet();
        $lembar->setTitle($this->namaLembar($judul));

        $semua = array_merge(
            [array_values($header)],
            array_map(fn ($item) => array_values(array_map(fn ($v) => $this->nilaiSel($v), (array) $item)), $baris)
        );

        $lembar->fromArray($semua, null, 'A1', true);

        $jumlahKolom = max(1, count($header));
        $kolomAkhir = Coordinate::stringFromColumnIndex($jumlahKolom);
        $jumlahBaris = count($semua);

        $lembar->getStyle('A1:'.$kolomAkhir.'1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FF065F46'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $lembar->freezePane('A2');
        $lembar->setAutoFilter('A1:'.$kolomAkhir.max(1, $jumlahBaris));

        foreach (range(1, $jumlahKolom) as $indeks) {
            $huruf = Coordinate::stringFromColumnIndex($indeks);
            $lebar = mb_strlen((string) ($header[$indeks - 1] ?? ''));

            foreach (array_slice($semua, 1) as $isiBaris) {
                $lebar = max($lebar, mb_strlen($this->teksSel($isiBaris[$indeks - 1] ?? '')));
            }

            $lembar->getColumnDimension($huruf)->setWidth(min(45, max(10, $lebar + 2)));
        }

        $berkas = tempnam(sys_get_temp_dir(), 'sikap-xlsx-');
        (new PenulisXlsx($spreadsheet))->save($berkas);

        $biner = (string) file_get_contents($berkas);
        @unlink($berkas);
        $spreadsheet->disconnectWorksheets();

        return $biner;
    }

    /** Judul lembar harus valid: maksimal 31 karakter tanpa karakter terlarang. */
    private function namaLembar(string $judul): string
    {
        $bersih = trim((string) preg_replace('/[\\\\\\/?*\\[\\]:]+/u', ' ', $judul));
        $bersih = mb_substr($bersih !== '' ? $bersih : 'Data', 0, 31);

        return $bersih !== '' ? $bersih : 'Data';
    }
}

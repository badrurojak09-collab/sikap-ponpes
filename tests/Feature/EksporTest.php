<?php

namespace Tests\Feature;

use App\Models\TahunAjaran;
use App\Services\PelanggaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class EksporTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function siapkan(): void
    {
        $this->aturPengaturan();
        $ta = $this->tahunAjaran();
        $santri = $this->santri(['nama' => 'Santri Ekspor']);
        $kategori = $this->kategori('ringan', 5);

        app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $this->keamanan());
    }

    public function test_ekspor_csv_pelanggaran(): void
    {
        $this->siapkan();

        $respons = $this->actingAs($this->keamanan())->get('/ekspor/pelanggaran/csv');

        $respons->assertOk();
        $this->assertStringContainsString('text/csv', (string) $respons->headers->get('content-type'));
        $isi = $respons->streamedContent();
        $this->assertStringContainsString('Nama Santri', $isi);
        $this->assertStringContainsString('Santri Ekspor', $isi);
    }

    public function test_ekspor_xlsx_pelanggaran_berupa_zip_valid(): void
    {
        $this->siapkan();

        $respons = $this->actingAs($this->keamanan())->get('/ekspor/pelanggaran/xlsx');

        $respons->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $respons->headers->get('content-type')
        );

        $isi = $respons->streamedContent();
        $this->assertStringStartsWith('PK', $isi);

        $berkas = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        file_put_contents($berkas, $isi);

        // File harus bisa dibaca kembali oleh PhpSpreadsheet.
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($berkas);
        $lembar = $spreadsheet->getActiveSheet();

        $this->assertSame('Pelanggaran', $lembar->getTitle());
        $this->assertSame('Nama Santri', $lembar->getCell('C1')->getValue());
        $this->assertSame('Santri Ekspor', $lembar->getCell('C2')->getValue());
        $this->assertTrue($lembar->getStyle('A1')->getFont()->getBold());

        $spreadsheet->disconnectWorksheets();
        @unlink($berkas);
    }

    public function test_ekspor_santri_dan_rekap_sp(): void
    {
        $this->siapkan();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/ekspor/santri/csv')->assertOk();
        $this->actingAs($admin)->get('/ekspor/surat/xlsx')->assertOk();
    }

    public function test_format_ekspor_tidak_dikenal_ditolak(): void
    {
        $this->siapkan();

        $this->actingAs($this->admin())->get('/ekspor/pelanggaran/pdf')->assertNotFound();
    }

    public function test_pemilik_tidak_bisa_ekspor(): void
    {
        $this->siapkan();

        $this->actingAs($this->pemilik())->get('/ekspor/pelanggaran/csv')->assertForbidden();
    }
}

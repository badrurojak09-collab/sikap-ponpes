<?php

namespace Tests\Feature;

use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Models\TemplateSurat;
use App\Services\SuratRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class SuratSpTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function siapkanSpTerbit(): SuratPeringatan
    {
        $this->aturPengaturan();
        $ta = $this->tahunAjaran();
        $santri = $this->santri([
            'nama' => 'Ahmad Fauzan',
            'nis' => 'S0001',
            'kamar' => 'A-01',
        ]);

        TemplateSurat::create([
            'nama' => 'Template Uji',
            'kop' => 'PONDOK PESANTREN UJI<br>Jl. Pengujian No. 1',
            'isi' => "Surat untuk {{nama_santri}} ({{nis}}) jenjang {{jenjang}}.\nPoin tahun ini: {{poin_tahun_ini}} poin.\nPoin akumulasi: {{poin_akumulasi}} poin.\nLevel: {{level_sp}}.\nNomor: {{nomor_surat}}.\nTanggal: {{tanggal}}.\nPemicu:\n{{ringkasan_pelanggaran}}",
            'catatan_kaki' => 'Dokumen uji.',
            'nama_keamanan' => 'Ust. Keamanan Uji',
            'jabatan_keamanan' => 'Kepala Keamanan',
            'nama_pengasuh' => 'KH. Pengasuh Uji',
            'jabatan_pengasuh' => 'Pengasuh',
            'aktif' => true,
        ]);

        $kategori = $this->kategori('berat', 40);
        app(\App\Services\PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $this->keamanan());

        $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        $sp->status = 'terbit';
        $sp->nomor_surat = 'SP-1/001/PP/2026-2027';
        $sp->tanggal_terbit = now()->toDateString();
        $sp->save();

        return $sp;
    }

    public function test_renderer_mengganti_semua_variabel_surat(): void
    {
        $sp = $this->siapkanSpTerbit();
        $data = app(SuratRenderer::class)->data($sp);

        $this->assertStringContainsString('Ahmad Fauzan', $data['isi']);
        $this->assertStringContainsString('S0001', $data['isi']);
        $this->assertStringContainsString('SP 1', $data['isi']);
        $this->assertStringContainsString('SP-1/001/PP/2026-2027', $data['isi']);
        $this->assertStringNotContainsString('{{', $data['isi']);
        $this->assertStringNotContainsString('{{', $data['kop']);
    }

    public function test_halaman_cetak_sp_tampil(): void
    {
        $sp = $this->siapkanSpTerbit();
        $admin = $this->admin();

        $this->actingAs($admin)->get("/sp/{$sp->id}/cetak")
            ->assertOk()
            ->assertSee('SURAT PERINGATAN 1')
            ->assertSee('Ahmad Fauzan')
            ->assertSee('SP-1/001/PP/2026-2027');
    }

    public function test_pdf_sp_bisa_diunduh(): void
    {
        $sp = $this->siapkanSpTerbit();
        $admin = $this->admin();

        $respons = $this->actingAs($admin)->get("/sp/{$sp->id}/pdf");

        $respons->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respons->headers->get('content-type'));

        $isi = $this->isiRespons($respons);
        $this->assertStringStartsWith('%PDF', $isi);
        $this->assertGreaterThan(1000, strlen($isi));
    }

    private function isiRespons($respons): string
    {
        $base = $respons->baseResponse;

        if ($base instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            return $respons->streamedContent();
        }

        if ($base instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            return (string) file_get_contents($base->getFile()->getPathname());
        }

        return (string) $respons->getContent();
    }

    public function test_sp_belum_terbit_tidak_bisa_dicetak(): void
    {
        $this->aturPengaturan();
        $ta = $this->tahunAjaran();
        $santri = $this->santri();

        $sp = SuratPeringatan::create([
            'santri_id' => $santri->id,
            'tahun_ajaran_id' => $ta->id,
            'level' => 1,
            'status' => 'menunggu_keamanan',
            'poin_tahun_ini' => 30,
            'poin_akumulasi' => 30,
        ]);

        $this->actingAs($this->admin())->get("/sp/{$sp->id}/cetak")->assertForbidden();
        $this->actingAs($this->admin())->get("/sp/{$sp->id}/pdf")->assertForbidden();
    }

    public function test_template_aktif_dipakai_untuk_kop(): void
    {
        $sp = $this->siapkanSpTerbit();
        $data = app(SuratRenderer::class)->data($sp);

        $this->assertStringContainsString('PONDOK PESANTREN UJI', $data['kop']);
        $this->assertSame('Ust. Keamanan Uji', $data['nama_keamanan']);
    }
}

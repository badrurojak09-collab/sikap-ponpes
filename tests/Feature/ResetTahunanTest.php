<?php

namespace Tests\Feature;

use App\Models\ArsipTahunan;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Services\PoinService;
use App\Services\ResetTahunanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class ResetTahunanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function siapkanData(): array
    {
        $this->aturPengaturan(['sp1_poin' => 10, 'sp2_poin' => 20, 'sp3_poin' => 30]);
        $taLalu = $this->tahunAjaran('2025/2026', true);
        $taBaru = $this->tahunAjaran('2026/2027', false, now()->startOfYear()->addYear()->toDateString());
        $santri = $this->santri();
        $kategori = $this->kategori('sedang', 25);
        $keamanan = $this->keamanan();

        app(\App\Services\PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $taLalu->id,
            'tanggal' => now()->toDateString(),
        ], $keamanan);

        // Terbitkan satu SP agar arsip mencatat SP.
        $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        $keamananSp = app(\App\Services\SuratPeringatanService::class);
        $keamananSp->ajukan($sp, $keamanan);
        $keamananSp->verifikasi($sp->fresh(), $keamanan);
        $keamananSp->setujui($sp->fresh(), $this->pengasuh());

        return [$taLalu, $taBaru, $santri->fresh()];
    }

    public function test_tutup_tahun_ajaran_mengarsipkan_dan_mereset_poin(): void
    {
        [$taLalu, $taBaru, $santri] = $this->siapkanData();

        $sebelumAkumulasi = $santri->poin_akumulasi;
        $this->assertSame(25, $santri->poin_tahun_ini);
        $this->assertSame(2, $santri->sp_level_aktif);

        $hasil = app(ResetTahunanService::class)->tutup($taLalu, $this->admin());

        $this->assertSame(1, $hasil['jumlah_arsip']);
        $this->assertSame('2026/2027', $hasil['tahun_berikutnya']);

        $santri->refresh();
        $this->assertSame(0, $santri->poin_tahun_ini);
        $this->assertSame(0, $santri->sp_level_aktif);
        $this->assertSame($sebelumAkumulasi, $santri->poin_akumulasi);

        $arsip = ArsipTahunan::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(25, $arsip->total_poin);
        $this->assertSame(1, $arsip->jumlah_sp);
        $this->assertSame(2, $arsip->sp_tertinggi);
        $this->assertNotNull($arsip->diarsipkan_pada);

        $this->assertFalse($taLalu->fresh()->aktif);
        $this->assertNotNull($taLalu->fresh()->ditutup_pada);
        $this->assertTrue($taBaru->fresh()->aktif);
    }

    public function test_tahun_ajaran_tidak_bisa_ditutup_dua_kali(): void
    {
        [$taLalu] = $this->siapkanData();

        app(ResetTahunanService::class)->tutup($taLalu, $this->admin());

        $this->expectException(\RuntimeException::class);
        app(ResetTahunanService::class)->tutup($taLalu->fresh(), $this->admin());
    }

    public function test_admin_bisa_menutup_tahun_lewat_halaman_master_tanpa_antrean(): void
    {
        [$taLalu, , $santri] = $this->siapkanData();

        $this->actingAs($this->admin())
            ->post("/master/tahun-ajaran/{$taLalu->id}/tutup", ['konfirmasi' => 1])
            ->assertRedirect();

        $this->assertNotNull($taLalu->fresh()->ditutup_pada);
        $this->assertSame(0, $santri->fresh()->poin_tahun_ini);
        $this->assertDatabaseHas('arsip_tahunan', ['santri_id' => $santri->id, 'total_poin' => 25]);
    }

    public function test_perintah_artisan_tahun_ajaran_tutup_berjalan_langsung(): void
    {
        [$taLalu, , $santri] = $this->siapkanData();

        $this->artisan('tahun-ajaran:tutup', ['tahun_ajaran' => $taLalu->nama])->assertSuccessful();

        $this->assertNotNull($taLalu->fresh()->ditutup_pada);
        $this->assertSame(0, $santri->fresh()->poin_tahun_ini);
    }

    public function test_poin_akumulasi_tetap_setelah_tahun_berganti(): void
    {
        [$taLalu, $taBaru, $santri] = $this->siapkanData();

        app(ResetTahunanService::class)->tutup($taLalu, $this->admin());

        $kategori = $this->kategori('ringan', 5);
        app(\App\Services\PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $taBaru->id,
            'tanggal' => now()->toDateString(),
        ], $this->keamanan());

        $santri->refresh();
        $this->assertSame(5, $santri->poin_tahun_ini);
        $this->assertSame(30, $santri->poin_akumulasi);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Pelanggaran;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Services\PelanggaranService;
use App\Services\PoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class PoinDanSpTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aturPengaturan();
    }

    public function test_poin_tahun_berjalan_dan_akumulasi_dihitung_terpisah(): void
    {
        $taLalu = $this->tahunAjaran('2025/2026', false);
        $taIni = $this->tahunAjaran('2026/2027', true);
        $santri = $this->santri();
        $kategori = $this->kategori('sedang', 20);

        Pelanggaran::create([
            'santri_id' => $santri->id, 'kategori_id' => $kategori->id, 'tahun_ajaran_id' => $taLalu->id,
            'tanggal' => now()->subYear()->toDateString(), 'tingkat' => 'sedang', 'poin' => 20,
        ]);
        Pelanggaran::create([
            'santri_id' => $santri->id, 'kategori_id' => $kategori->id, 'tahun_ajaran_id' => $taIni->id,
            'tanggal' => now()->toDateString(), 'tingkat' => 'sedang', 'poin' => 20,
        ]);
        // Pelanggaran batal tidak dihitung.
        Pelanggaran::create([
            'santri_id' => $santri->id, 'kategori_id' => $kategori->id, 'tahun_ajaran_id' => $taIni->id,
            'tanggal' => now()->toDateString(), 'tingkat' => 'sedang', 'poin' => 20, 'status' => 'dibatalkan',
        ]);

        $poin = app(PoinService::class);
        $santri = $poin->sinkronSantri($santri, $taIni);

        $this->assertSame(20, $santri->poin_tahun_ini);
        $this->assertSame(40, $santri->poin_akumulasi);
    }

    public function test_ambang_sp_menentukan_level(): void
    {
        $this->aturPengaturan(['sp1_poin' => 10, 'sp2_poin' => 20, 'sp3_poin' => 50]);
        $poin = app(PoinService::class);

        $this->assertSame(0, $poin->levelUntukPoin(9));
        $this->assertSame(1, $poin->levelUntukPoin(10));
        $this->assertSame(2, $poin->levelUntukPoin(25));
        $this->assertSame(3, $poin->levelUntukPoin(50));
    }

    public function test_input_pelanggaran_membuat_draft_sp_otomatis(): void
    {
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 35);
        $keamanan = $this->keamanan();

        $this->actingAs($keamanan)->post('/pelanggaran', [
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
            'catatan' => 'Terkait di masjid.',
        ])->assertRedirect();

        $santri->refresh();
        $this->assertSame(35, $santri->poin_tahun_ini);

        $sp = SuratPeringatan::where('santri_id', $santri->id)->first();
        $this->assertNotNull($sp);
        $this->assertSame(1, $sp->level);
        $this->assertContains($sp->status, ['draft', 'menunggu_keamanan']);
        $this->assertSame(35, $sp->poin_tahun_ini);
    }

    public function test_draf_tunggal_dinaikkan_ke_level_tertinggi(): void
    {
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 35);
        $keamanan = $this->keamanan();

        $service = app(PelanggaranService::class);
        foreach ([1, 2] as $i) {
            $service->catat([
                'santri_id' => $santri->id,
                'kategori_id' => $kategori->id,
                'tahun_ajaran_id' => $ta->id,
                'tanggal' => now()->toDateString(),
                'catatan' => 'Pelanggaran ke-'.$i,
            ], $keamanan);
        }

        // 70 poin melewati ambang SP2: draf SP1 dinaikkan, bukan digandakan.
        $daftar = SuratPeringatan::where('santri_id', $santri->id)->get();
        $this->assertCount(1, $daftar);
        $this->assertSame(2, $daftar->first()->level);
    }

    public function test_pelanggaran_besar_langsung_merekomendasikan_sp3(): void
    {
        $this->aturPengaturan(['sp1_poin' => 10, 'sp2_poin' => 20, 'sp3_poin' => 30]);
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 35);

        app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $this->keamanan());

        $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(3, $sp->level);
        $this->assertSame('draft', $sp->status);
        $this->assertSame(35, $santri->fresh()->poin_tahun_ini);
        $this->assertSame(3, $this->rekomendasiLevel($santri));
    }

    public function test_rekomendasi_tampil_dan_bisa_diproses_jadi_draf(): void
    {
        $this->aturPengaturan(['sp1_poin' => 10, 'sp2_poin' => 20, 'sp3_poin' => 30]);
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 35);
        $keamanan = $this->keamanan();

        app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $keamanan);

        // Hapus draf otomatis agar alur proses manual diuji dari awal.
        SuratPeringatan::where('santri_id', $santri->id)->delete();

        $this->actingAs($keamanan)
            ->get("/santri/{$santri->id}")
            ->assertOk()
            ->assertSee('Rekomendasi SP')
            ->assertSee('Buat draf SP 3');

        $this->actingAs($this->pemilik())
            ->post("/santri/{$santri->id}/rekomendasi-sp")
            ->assertForbidden();

        $this->actingAs($keamanan)
            ->post("/santri/{$santri->id}/rekomendasi-sp")
            ->assertRedirect();

        $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(3, $sp->level);
        $this->assertSame('draft', $sp->status);
        $this->assertSame($keamanan->id, $sp->dibuat_oleh);
    }

    private function rekomendasiLevel(Santri $santri): int
    {
        return (int) (app(\App\Services\SuratPeringatanService::class)->rekomendasi($santri)['level'] ?? 0);
    }

    public function test_override_poin_admin_menghitung_ulang_dan_masuk_audit(): void
    {
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('sedang', 20);
        $admin = $this->admin();

        $pelanggaran = app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $admin);

        $this->actingAs($admin)
            ->patch("/pelanggaran/{$pelanggaran->id}/poin", ['poin' => 5, 'alasan' => 'Verifikasi ulang'])
            ->assertRedirect();

        $this->assertSame(5, $santri->fresh()->poin_tahun_ini);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'override_poin', 'model_id' => $pelanggaran->id]);
    }

    public function test_poin_override_manual_admin_tidak_bisa_dilakukan_ustaz(): void
    {
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori();
        $ustaz = $this->ustaz();

        $pelanggaran = app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $ustaz);

        $this->actingAs($ustaz)
            ->patch("/pelanggaran/{$pelanggaran->id}/poin", ['poin' => 1])
            ->assertForbidden();
    }

    public function test_santri_tanpa_wali_tetap_bisa_disimpan_admin(): void
    {
        $jenjang = $this->jenjang();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/santri', [
            'nis' => 'NIS-001',
            'nama' => 'Santri Tanpa Wali',
            'jenjang_id' => $jenjang->id,
            'tahun_masuk' => 2026,
            'status' => 'aktif',
        ])->assertRedirect();

        $this->assertDatabaseHas('santri', ['nis' => 'NIS-001', 'nama_wali' => null]);
    }
}

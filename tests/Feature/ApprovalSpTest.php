<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Services\PelanggaranService;
use App\Services\SuratPeringatanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class ApprovalSpTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function siapkanSp(): array
    {
        $this->aturPengaturan(['sp1_poin' => 30]);
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 40);

        $sp = app(SuratPeringatanService::class)->buatRekomendasi($santri, null, 'Uji alur approval');
        if ($sp === null) {
            app(PelanggaranService::class)->catat([
                'santri_id' => $santri->id,
                'kategori_id' => $kategori->id,
                'tahun_ajaran_id' => $ta->id,
                'tanggal' => now()->toDateString(),
            ], $this->keamanan());

            $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        }

        return [$sp, $santri, $ta];
    }

    public function test_alur_lengkap_keamanan_lalu_pengasuh(): void
    {
        [$sp, $santri] = $this->siapkanSp();
        $keamanan = $this->keamanan();
        $pengasuh = $this->pengasuh();

        // Ajukan ke antrean Keamanan.
        $this->actingAs($keamanan)->post("/sp/{$sp->id}/ajukan")->assertRedirect();
        $this->assertSame('menunggu_keamanan', $sp->fresh()->status);

        // Pengasuh belum bisa menyetujui sebelum verifikasi Keamanan.
        $this->actingAs($pengasuh)->post("/sp/{$sp->id}/setujui")->assertForbidden();

        // Verifikasi Keamanan.
        $this->actingAs($keamanan)->post("/sp/{$sp->id}/verifikasi", ['catatan' => 'Data lengkap'])->assertRedirect();
        $this->assertSame('menunggu_pengasuh', $sp->fresh()->status);

        // Approval final Pengasuh.
        $this->actingAs($pengasuh)->post("/sp/{$sp->id}/setujui", ['catatan' => 'Setuju'])->assertRedirect();

        $sp->refresh();
        $this->assertSame('terbit', $sp->status);
        $this->assertNotNull($sp->nomor_surat);
        $this->assertNotNull($sp->tanggal_terbit);
        $this->assertSame($pengasuh->id, $sp->disetujui_oleh);
        $this->assertSame(1, $santri->fresh()->sp_level_aktif);
        $this->assertDatabaseCount('sp_persetujuan', 3);
    }

    public function test_penolakan_sp_menyimpan_alasan(): void
    {
        [$sp] = $this->siapkanSp();
        $keamanan = $this->keamanan();

        $this->actingAs($keamanan)->post("/sp/{$sp->id}/ajukan")->assertRedirect();
        $this->actingAs($keamanan)
            ->post("/sp/{$sp->id}/tolak", ['alasan' => 'Bukti belum cukup'])
            ->assertRedirect();

        $sp->refresh();
        $this->assertSame('ditolak', $sp->status);
        $this->assertSame('Bukti belum cukup', $sp->catatan_penolakan);
    }

    public function test_eskalasi_ustaz_menghasilkan_antrean_keamanan(): void
    {
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 40);
        $ustaz = $this->ustaz();

        app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $ustaz);

        // Rekomendasi otomatis masih draft; ustaz mengeskalasi.
        $this->actingAs($ustaz)
            ->post("/santri/{$santri->id}/eskalasi", ['alasan' => 'Pelanggaran adab berulang'])
            ->assertRedirect();

        $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame('menunggu_keamanan', $sp->status);
        $this->assertDatabaseHas('sp_persetujuan', ['surat_peringatan_id' => $sp->id, 'aksi' => 'eskalasi']);
    }

    public function test_nomor_surat_berurutan_per_tahun_ajaran(): void
    {
        $this->aturPengaturan(['sp1_poin' => 10, 'sp2_poin' => 20, 'sp3_poin' => 30]);
        $ta = $this->tahunAjaran();
        $pengasuh = $this->pengasuh();
        $keamanan = $this->keamanan();

        $nomor = [];

        foreach (range(1, 2) as $i) {
            $santri = $this->santri(['nama' => 'Santri Nomor '.$i]);
            $kategori = $this->kategori('berat', 30);

            app(PelanggaranService::class)->catat([
                'santri_id' => $santri->id,
                'kategori_id' => $kategori->id,
                'tahun_ajaran_id' => $ta->id,
                'tanggal' => now()->toDateString(),
            ], $keamanan);

            $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
            $this->actingAs($keamanan)->post("/sp/{$sp->id}/ajukan");
            $this->actingAs($keamanan)->post("/sp/{$sp->id}/verifikasi");
            $this->actingAs($pengasuh)->post("/sp/{$sp->id}/setujui");

            $nomor[] = $sp->fresh()->nomor_surat;
        }

        $this->assertNotSame($nomor[0], $nomor[1]);
        $this->assertStringContainsString('001', $nomor[0]);
        $this->assertStringContainsString('002', $nomor[1]);
    }

    public function test_nomor_surat_memakai_kode_pondok_dari_pengaturan(): void
    {
        $this->aturPengaturan([
            'sp1_poin' => 10,
            'format_nomor_surat' => 'SP-{level}/{urut}/PP-{pondok}/{tahun_ajaran}',
        ]);
        Pengaturan::simpan('nama_pondok', 'Pondok Pesantren Nurul Huda');

        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 30);
        $keamanan = $this->keamanan();
        $pengasuh = $this->pengasuh();

        app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $keamanan);

        $sp = SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        $this->actingAs($keamanan)->post("/sp/{$sp->id}/ajukan");
        $this->actingAs($keamanan)->post("/sp/{$sp->id}/verifikasi");
        $this->actingAs($pengasuh)->post("/sp/{$sp->id}/setujui");

        $this->assertStringContainsString('PP-NURULHUDA', (string) $sp->fresh()->nomor_surat);
    }

    public function test_approval_ditolak_bila_status_tidak_sesuai(): void
    {
        [$sp] = $this->siapkanSp();

        $this->expectException(\RuntimeException::class);
        app(SuratPeringatanService::class)->setujui($sp, $this->pengasuh());
    }
}

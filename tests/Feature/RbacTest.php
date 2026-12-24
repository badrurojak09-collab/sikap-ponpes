<?php

namespace Tests\Feature;

use App\Models\Pelanggaran;
use App\Models\SuratPeringatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aturPengaturan();
        $this->tahunAjaran();
    }

    public function test_admin_bisa_membuka_master_data(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/master/jenjang')->assertOk();
        $this->actingAs($admin)->get('/master/kategori')->assertOk();
        $this->actingAs($admin)->get('/master/tahun-ajaran')->assertOk();
        $this->actingAs($admin)->get('/master/template-surat')->assertOk();
        $this->actingAs($admin)->get('/master/pengaturan')->assertOk();
        $this->actingAs($admin)->get('/pengguna')->assertOk();
        $this->actingAs($admin)->get('/audit-log')->assertOk();
    }

    public function test_keamanan_tidak_bisa_membuka_master_data(): void
    {
        $keamanan = $this->keamanan();

        $this->actingAs($keamanan)->get('/master/jenjang')->assertForbidden();
        $this->actingAs($keamanan)->get('/pengguna')->assertForbidden();
        $this->actingAs($keamanan)->get('/audit-log')->assertForbidden();
    }

    public function test_ustaz_bisa_input_pelanggaran_tetapi_tidak_bisa_approve_sp(): void
    {
        $ustaz = $this->ustaz();
        $santri = $this->santri();

        $this->actingAs($ustaz)->get('/pelanggaran/tambah')->assertOk();

        $sp = SuratPeringatan::create([
            'santri_id' => $santri->id,
            'tahun_ajaran_id' => \App\Models\TahunAjaran::first()->id,
            'level' => 1,
            'status' => 'menunggu_pengasuh',
            'poin_tahun_ini' => 30,
            'poin_akumulasi' => 30,
        ]);

        $this->actingAs($ustaz)->post("/sp/{$sp->id}/setujui")->assertForbidden();
        $this->actingAs($ustaz)->post("/sp/{$sp->id}/verifikasi")->assertForbidden();
        // Ustaz tidak boleh menghapus pelanggaran.
        $pelanggaran = Pelanggaran::create([
            'santri_id' => $santri->id,
            'kategori_id' => $this->kategori()->id,
            'tahun_ajaran_id' => \App\Models\TahunAjaran::first()->id,
            'tanggal' => now()->toDateString(),
            'tingkat' => 'ringan',
            'poin' => 10,
        ]);
        $this->actingAs($ustaz)->delete("/pelanggaran/{$pelanggaran->id}")->assertForbidden();
    }

    public function test_keamanan_bisa_verifikasi_tetapi_pengasuh_yang_approve(): void
    {
        $santri = $this->santri();
        $ta = \App\Models\TahunAjaran::first();

        $sp = SuratPeringatan::create([
            'santri_id' => $santri->id,
            'tahun_ajaran_id' => $ta->id,
            'level' => 1,
            'status' => 'menunggu_keamanan',
            'poin_tahun_ini' => 30,
            'poin_akumulasi' => 30,
        ]);

        $this->actingAs($this->pengasuh())->post("/sp/{$sp->id}/verifikasi")->assertForbidden();
        $this->actingAs($this->keamanan())->post("/sp/{$sp->id}/setujui")->assertForbidden();
        $this->actingAs($this->keamanan())->post("/sp/{$sp->id}/verifikasi")->assertRedirect();
        $this->assertSame('menunggu_pengasuh', $sp->fresh()->status);
    }

    public function test_pemilik_hanya_bisa_melihat_dashboard_dan_analitik(): void
    {
        $pemilik = $this->pemilik();

        $this->actingAs($pemilik)->get('/dashboard')->assertOk();
        $this->actingAs($pemilik)->get('/analitik')->assertOk();
        $this->actingAs($pemilik)->get('/sp')->assertOk();
        $this->actingAs($pemilik)->get('/pelanggaran')->assertForbidden();
        $this->actingAs($pemilik)->get('/santri')->assertForbidden();
        $this->actingAs($pemilik)->get('/pelanggaran/tambah')->assertForbidden();
        $this->actingAs($pemilik)->get('/master/jenjang')->assertForbidden();
    }

    public function test_ustaz_hanya_melihat_santri_bimbingannya(): void
    {
        $ustaz = $this->ustaz();
        $santriSendiri = $this->santri(['nama' => 'Bimbingan Sendiri', 'pembimbing_id' => $ustaz->id]);
        $santriLain = $this->santri(['nama' => 'Bimbingan Ustaz Lain', 'pembimbing_id' => $this->ustaz()->id]);

        $this->actingAs($ustaz)->get('/santri')
            ->assertOk()
            ->assertSee('Bimbingan Sendiri')
            ->assertDontSee('Bimbingan Ustaz Lain');

        $this->actingAs($ustaz)->get("/santri/{$santriLain->id}")->assertForbidden();
        $this->actingAs($ustaz)->get("/santri/{$santriSendiri->id}")->assertOk();
    }

    public function test_aksesoris_wali_tidak_bisa_membuka_menu_staf(): void
    {
        $wali = $this->wali();

        $this->actingAs($wali)->get('/pelanggaran')->assertForbidden();
        $this->actingAs($wali)->get('/dashboard')->assertRedirect('/wali');
    }
}

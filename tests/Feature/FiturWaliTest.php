<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class FiturWaliTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_fitur_wali_mati_menutup_akses_wali(): void
    {
        $this->aturPengaturan(['wali_fitur_aktif' => '0']);
        $wali = $this->wali();
        $santri = $this->santri(['wali_user_id' => $wali->id]);

        $this->actingAs($wali)->get('/wali')->assertForbidden();
        $this->actingAs($wali)->get("/wali/santri/{$santri->id}")->assertForbidden();
    }

    public function test_fitur_wali_aktif_hanya_menampilkan_anak_sendiri(): void
    {
        $this->aturPengaturan(['wali_fitur_aktif' => '1']);
        $wali = $this->wali();
        $anak = $this->santri(['nama' => 'Anak Kandung', 'wali_user_id' => $wali->id]);
        $bukanAnak = $this->santri(['nama' => 'Bukan Anak']);

        $this->actingAs($wali)->get('/wali')
            ->assertOk()
            ->assertSee('Anak Kandung')
            ->assertDontSee('Bukan Anak');

        $this->actingAs($wali)->get("/wali/santri/{$anak->id}")->assertOk();
        $this->actingAs($wali)->get("/wali/santri/{$bukanAnak->id}")->assertForbidden();
    }

    public function test_wali_tidak_bisa_melihat_sp_yang_belum_terbit(): void
    {
        $this->aturPengaturan(['wali_fitur_aktif' => '1']);
        $wali = $this->wali();
        $santri = $this->santri(['wali_user_id' => $wali->id]);
        $ta = $this->tahunAjaran();

        $sp = SuratPeringatan::create([
            'santri_id' => $santri->id,
            'tahun_ajaran_id' => $ta->id,
            'level' => 1,
            'status' => 'menunggu_keamanan',
            'poin_tahun_ini' => 30,
            'poin_akumulasi' => 30,
        ]);

        $this->actingAs($wali)->get("/sp/{$sp->id}")->assertForbidden();
        $this->actingAs($wali)->get("/sp/{$sp->id}/pdf")->assertForbidden();

        $sp->status = 'terbit';
        $sp->nomor_surat = 'SP-1/001/PP/2026-2027';
        $sp->save();

        $this->actingAs($wali)->get("/sp/{$sp->id}")->assertOk();
    }

    public function test_admin_bisa_mengubah_toggle_fitur_wali(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put('/master/pengaturan', [
            'nama_pondok' => 'Pondok Uji',
            'alamat_pondok' => 'Jl. Uji',
            'sp1_poin' => 30,
            'sp2_poin' => 60,
            'sp3_poin' => 100,
            'format_nomor_surat' => 'SP-{level}/{urut}/PP/{tahun_ajaran}',
            'wali_fitur_aktif' => 1,
            'wali_wajib' => 1,
        ])->assertRedirect();

        $this->assertTrue(Pengaturan::nyala('wali_fitur_aktif', false));
        $this->assertTrue(Pengaturan::nyala('wali_wajib', false));
    }

    public function test_wali_wajib_membuat_validasi_data_wali_required(): void
    {
        $this->aturPengaturan(['wali_wajib' => '1']);
        $admin = $this->admin();
        $jenjang = $this->jenjang();

        $this->actingAs($admin)->post('/santri', [
            'nis' => 'NIS-W1',
            'nama' => 'Tanpa Wali',
            'jenjang_id' => $jenjang->id,
            'tahun_masuk' => 2026,
            'status' => 'aktif',
        ])->assertSessionHasErrors(['nama_wali', 'telepon_wali']);
    }

    public function test_data_wali_opsional_saat_wajib_mati(): void
    {
        $this->aturPengaturan(['wali_wajib' => '0']);
        $admin = $this->admin();
        $jenjang = $this->jenjang();

        $this->actingAs($admin)->post('/santri', [
            'nis' => 'NIS-W2',
            'nama' => 'Tanpa Wali Oke',
            'jenjang_id' => $jenjang->id,
            'tahun_masuk' => 2026,
            'status' => 'aktif',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('santri', ['nis' => 'NIS-W2']);
    }
}

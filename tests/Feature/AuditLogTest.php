<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\TahunAjaran;
use App\Services\PelanggaranService;
use App\Services\SuratPeringatanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_pencatatan_pelanggaran_masuk_audit_log(): void
    {
        $this->aturPengaturan();
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori();
        $keamanan = $this->keamanan();

        app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $keamanan);

        $log = AuditLog::where('aksi', 'catat_pelanggaran')->first();

        $this->assertNotNull($log);
        $this->assertSame($keamanan->id, $log->user_id);
        $this->assertSame('App\Models\Pelanggaran', $log->model_type);
        $this->assertIsArray($log->data_baru);
        $this->assertArrayHasKey('poin', $log->data_baru);
    }

    public function test_approval_sp_mencatat_jejak_audit(): void
    {
        $this->aturPengaturan(['sp1_poin' => 10]);
        $ta = $this->tahunAjaran();
        $santri = $this->santri();
        $kategori = $this->kategori('berat', 30);
        $keamanan = $this->keamanan();

        app(PelanggaranService::class)->catat([
            'santri_id' => $santri->id,
            'kategori_id' => $kategori->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal' => now()->toDateString(),
        ], $keamanan);

        $sp = \App\Models\SuratPeringatan::where('santri_id', $santri->id)->firstOrFail();
        $service = app(SuratPeringatanService::class);
        $service->ajukan($sp, $keamanan);
        $service->verifikasi($sp->fresh(), $keamanan);

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'ajukan_sp', 'model_id' => $sp->id]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'verifikasi_sp', 'model_id' => $sp->id]);
    }

    public function test_hanya_admin_bisa_membuka_halaman_audit(): void
    {
        $this->aturPengaturan();

        $this->actingAs($this->admin())->get('/audit-log')->assertOk();
        $this->actingAs($this->ustaz())->get('/audit-log')->assertForbidden();
        $this->actingAs($this->keamanan())->get('/audit-log')->assertForbidden();
    }

    public function test_audit_log_tidak_punya_route_ubah_atau_hapus(): void
    {
        $this->aturPengaturan();
        $admin = $this->admin();

        $this->actingAs($admin)->delete('/audit-log')->assertStatus(405);
        $this->actingAs($admin)->put('/audit-log')->assertStatus(405);
    }
}

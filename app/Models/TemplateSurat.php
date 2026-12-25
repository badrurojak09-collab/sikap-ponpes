<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateSurat extends Model
{
    protected $table = 'template_surat';

    protected $fillable = [
        'nama', 'kop', 'isi', 'catatan_kaki',
        'nama_keamanan', 'jabatan_keamanan', 'nama_pengasuh', 'jabatan_pengasuh', 'aktif',
    ];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public const VARIABEL = [
        '{{nama_santri}}' => 'Nama santri',
        '{{nis}}' => 'NIS santri',
        '{{jenjang}}' => 'Klaster jenjang',
        '{{kamar}}' => 'Kamar / asrama',
        '{{poin_tahun_ini}}' => 'Poin tahun ajaran berjalan',
        '{{poin_akumulasi}}' => 'Poin akumulasi selama mondok',
        '{{level_sp}}' => 'Level SP (SP 1/2/3)',
        '{{nomor_surat}}' => 'Nomor surat',
        '{{tanggal}}' => 'Tanggal surat',
        '{{tahun_ajaran}}' => 'Tahun ajaran',
        '{{nama_pondok}}' => 'Nama pondok dari Pengaturan',
        '{{alamat_pondok}}' => 'Alamat pondok dari Pengaturan',
        '{{ringkasan_pelanggaran}}' => 'Daftar pelanggaran pemicu',
    ];

    public static function aktif(): ?self
    {
        return static::query()->where('aktif', true)->orderByDesc('id')->first();
    }
}

<?php

namespace Tests\Concerns;

use App\Models\Jenjang;
use App\Models\KategoriPelanggaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;

trait MembuatData
{
    protected function pengguna(string $role, array $atribut = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'aktif' => true,
            'password' => 'Ponpes123!',
        ], $atribut));
    }

    protected function admin(): User
    {
        return $this->pengguna(User::ROLE_ADMIN);
    }

    protected function keamanan(): User
    {
        return $this->pengguna(User::ROLE_KEAMANAN);
    }

    protected function ustaz(): User
    {
        return $this->pengguna(User::ROLE_USTAZ);
    }

    protected function pengasuh(): User
    {
        return $this->pengguna(User::ROLE_PENGASUH);
    }

    protected function pemilik(): User
    {
        return $this->pengguna(User::ROLE_PEMILIK);
    }

    protected function wali(): User
    {
        return $this->pengguna(User::ROLE_WALI);
    }

    protected function jenjang(string $nama = 'SMP'): Jenjang
    {
        return Jenjang::firstOrCreate(
            ['kode' => $nama],
            ['nama' => $nama, 'urutan' => 1, 'aktif' => true]
        );
    }

    protected function tahunAjaran(string $nama = '2026/2027', bool $aktif = true, ?string $mulai = null): TahunAjaran
    {
        $awal = $mulai ? \Illuminate\Support\Carbon::parse($mulai) : now()->startOfYear();

        return TahunAjaran::create([
            'nama' => $nama,
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_selesai' => $awal->copy()->endOfYear()->toDateString(),
            'aktif' => $aktif,
        ]);
    }

    protected function kategori(string $tingkat = 'ringan', int $poin = 10): KategoriPelanggaran
    {
        return KategoriPelanggaran::create([
            'nama' => 'Kategori '.$tingkat.' '.$poin,
            'tingkat' => $tingkat,
            'poin' => $poin,
            'aktif' => true,
        ]);
    }

    protected function santri(array $atribut = []): Santri
    {
        static $nomor = 0;
        $nomor++;

        return Santri::create(array_merge([
            'nis' => 'T'.$nomor.str_pad((string) random_int(1, 9999), 4, '0'),
            'nama' => 'Santri Uji '.$nomor,
            'jenjang_id' => $this->jenjang()->id,
            'tahun_masuk' => 2025,
            'status' => 'aktif',
        ], $atribut));
    }

    /** Atur pengaturan dasar: aktifkan fitur wali dan ambang default. */
    protected function aturPengaturan(array $nilai = []): void
    {
        $bawaan = [
            'sp1_poin' => 30,
            'sp2_poin' => 60,
            'sp3_poin' => 100,
            'wali_fitur_aktif' => '1',
            'wali_wajib' => '0',
            'format_nomor_surat' => 'SP-{level}/{urut}/PP/{tahun_ajaran}',
        ];

        foreach (array_merge($bawaan, $nilai) as $kunci => $isi) {
            Pengaturan::simpan($kunci, $isi);
        }
    }
}

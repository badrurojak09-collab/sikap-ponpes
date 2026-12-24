<?php

namespace App\Services;

use App\Models\KategoriPelanggaran;
use App\Models\Pelanggaran;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PelanggaranService
{
    public function __construct(
        private PoinService $poin,
        private SuratPeringatanService $surat,
        private AuditService $audit,
    ) {}

    /**
     * Simpan pelanggaran baru. Poin santri dan rekomendasi SP dihitung
     * di dalam satu transaksi database.
     */
    public function catat(array $data, User $user): Pelanggaran
    {
        return DB::transaction(function () use ($data, $user) {
            $santri = Santri::query()->whereKey($data['santri_id'])->lockForUpdate()->firstOrFail();
            $kategori = KategoriPelanggaran::query()->findOrFail($data['kategori_id']);
            $tahunAjaran = TahunAjaran::query()->findOrFail($data['tahun_ajaran_id']);

            $pelanggaran = Pelanggaran::create([
                'santri_id' => $santri->id,
                'kategori_id' => $kategori->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'dicatat_oleh' => $user->id,
                'tanggal' => $data['tanggal'],
                'tingkat' => $kategori->tingkat,
                'poin' => $kategori->poin,
                'catatan' => $data['catatan'] ?? null,
                'bukti_path' => $data['bukti_path'] ?? null,
                'status' => 'tercatat',
            ]);

            $santri = $this->poin->sinkronSantri($santri, $tahunAjaran);

            $this->surat->buatRekomendasi(
                $santri,
                $user,
                'Rekomendasi otomatis dari pencatatan pelanggaran tanggal '.$pelanggaran->tanggal->format('d/m/Y').'.'
            );

            $this->audit->catat('catat_pelanggaran', $pelanggaran, null, $pelanggaran->getAttributes(), $user->id);

            return $pelanggaran;
        });
    }

    /** Ubah poin satu pelanggaran (override manual admin), dicatat di audit log. */
    public function ubahPoin(Pelanggaran $pelanggaran, int $poinBaru, User $user, ?string $alasan = null): Pelanggaran
    {
        return DB::transaction(function () use ($pelanggaran, $poinBaru, $user, $alasan) {
            $lama = $pelanggaran->getAttributes();
            $lamaPoin = (int) $pelanggaran->poin;

            $pelanggaran->poin = max(0, $poinBaru);
            $pelanggaran->save();

            $santri = $pelanggaran->santri;
            $santri = $this->poin->sinkronSantri($santri, $pelanggaran->tahunAjaran);

            $this->surat->buatRekomendasi($santri, $user, 'Poin disesuaikan manual dari '.$lamaPoin.' menjadi '.$pelanggaran->poin.'. '.$alasan);

            $this->audit->catat('override_poin', $pelanggaran, $lama, [
                'poin' => $pelanggaran->poin,
                'poin_lama' => $lamaPoin,
                'alasan' => $alasan,
                'oleh' => $user->email,
            ], $user->id);

            return $pelanggaran;
        });
    }

    /** Batalkan pelanggaran (admin) dan hitung ulang poin. */
    public function batalkan(Pelanggaran $pelanggaran, User $user, ?string $alasan = null): Pelanggaran
    {
        return DB::transaction(function () use ($pelanggaran, $user, $alasan) {
            $lama = $pelanggaran->getAttributes();

            $pelanggaran->status = 'dibatalkan';
            $pelanggaran->save();

            $this->poin->sinkronSantri($pelanggaran->santri, $pelanggaran->tahunAjaran);
            $this->audit->catat('batalkan_pelanggaran', $pelanggaran, $lama, [
                'alasan' => $alasan,
                'oleh' => $user->email,
            ], $user->id);

            return $pelanggaran;
        });
    }
}

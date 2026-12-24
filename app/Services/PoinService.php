<?php

namespace App\Services;

use App\Models\Pelanggaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\TahunAjaran;

class PoinService
{
    public const BAWAAN_SP1 = 30;

    public const BAWAAN_SP2 = 60;

    public const BAWAAN_SP3 = 100;

    /** Ambang batas SP yang berlaku (bisa diubah admin). */
    public function ambang(): array
    {
        return [
            1 => Pengaturan::angka('sp1_poin', self::BAWAAN_SP1),
            2 => Pengaturan::angka('sp2_poin', self::BAWAAN_SP2),
            3 => Pengaturan::angka('sp3_poin', self::BAWAAN_SP3),
        ];
    }

    /** Level SP yang dicapai oleh sejumlah poin tahun berjalan. */
    public function levelUntukPoin(int $poin): int
    {
        $ambang = $this->ambang();

        if ($poin >= $ambang[3]) {
            return 3;
        }

        if ($poin >= $ambang[2]) {
            return 2;
        }

        if ($poin >= $ambang[1]) {
            return 1;
        }

        return 0;
    }

    /** Ambang poin untuk level tertentu (0 bila belum ada). */
    public function ambangLevel(int $level): int
    {
        return $this->ambang()[$level] ?? 0;
    }

    /** Poin pada satu tahun ajaran (hanya pelanggaran yang tidak dibatalkan). */
    public function poinTahunAjaran(Santri $santri, ?TahunAjaran $tahunAjaran): int
    {
        if (! $tahunAjaran) {
            return 0;
        }

        return (int) Pelanggaran::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('status', '!=', 'dibatalkan')
            ->sum('poin');
    }

    /** Akumulasi poin sepanjang masa mondok (semua tahun ajaran, arsip tetap dihitung). */
    public function poinAkumulasi(Santri $santri): int
    {
        return (int) Pelanggaran::query()
            ->where('santri_id', $santri->id)
            ->where('status', '!=', 'dibatalkan')
            ->sum('poin');
    }

    /** Rekap pelanggaran per tingkat pada satu tahun ajaran. */
    public function rekapTingkat(Santri $santri, ?TahunAjaran $tahunAjaran): array
    {
        $rekap = ['ringan' => 0, 'sedang' => 0, 'berat' => 0];

        if (! $tahunAjaran) {
            return $rekap;
        }

        $baris = Pelanggaran::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('status', '!=', 'dibatalkan')
            ->selectRaw('tingkat, SUM(poin) as total, COUNT(*) as jumlah')
            ->groupBy('tingkat')
            ->get();

        foreach ($baris as $item) {
            $rekap[$item->tingkat] = (int) $item->total;
        }

        return $rekap;
    }

    /**
     * Sinkronkan cache poin pada baris santri.
     * Dipanggil setiap kali pelanggaran berubah atau SP terbit.
     */
    public function sinkronSantri(Santri $santri, ?TahunAjaran $tahunAjaran = null): Santri
    {
        $tahunAjaran ??= TahunAjaran::aktif();

        $santri->poin_tahun_ini = $this->poinTahunAjaran($santri, $tahunAjaran);
        $santri->poin_akumulasi = $this->poinAkumulasi($santri);

        $levelTerbit = (int) $santri->suratPeringatan()
            ->where('status', 'terbit')
            ->max('level');

        $santri->sp_level_aktif = $levelTerbit;
        $santri->save();

        return $santri;
    }

    /** Santri yang mendekati ambang SP (>= 75% ambang berikutnya). */
    public function mendekatiAmbang(int $batas = 10, ?int $jenjangId = null): array
    {
        $ambang = $this->ambang();

        return Santri::query()
            ->aktif()
            ->jenjang($jenjangId)
            ->with('jenjang')
            ->orderByDesc('poin_tahun_ini')
            ->limit($batas)
            ->get()
            ->map(function (Santri $santri) use ($ambang) {
                $berikut = min(3, $santri->sp_level_aktif + 1);
                $target = $ambang[$berikut] ?? 0;

                return [
                    'santri' => $santri,
                    'target' => $target,
                    'selisih' => max(0, $target - $santri->poin_tahun_ini),
                    'persen' => $target > 0 ? min(100, (int) round($santri->poin_tahun_ini / $target * 100)) : 0,
                ];
            })
            ->filter(fn (array $baris) => $baris['target'] > 0)
            ->values()
            ->all();
    }
}

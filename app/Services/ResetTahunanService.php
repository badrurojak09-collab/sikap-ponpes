<?php

namespace App\Services;

use App\Models\ArsipTahunan;
use App\Models\Pelanggaran;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResetTahunanService
{
    public function __construct(
        private PoinService $poin,
        private AuditService $audit,
    ) {}

    /**
     * Tutup satu tahun ajaran:
     * 1. arsipkan poin & SP tiap santri ke tabel arsip_tahunan,
     * 2. reset poin tahun berjalan & level SP aktif (akumulasi mondok tetap),
     * 3. aktifkan tahun ajaran berikutnya bila tersedia.
     */
    public function tutup(TahunAjaran $tahunAjaran, ?User $user = null): array
    {
        return DB::transaction(function () use ($tahunAjaran, $user) {
            /** @var TahunAjaran $tahunAjaran */
            $tahunAjaran = TahunAjaran::query()->whereKey($tahunAjaran->getKey())->lockForUpdate()->firstOrFail();

            if ($tahunAjaran->sudahDitutup()) {
                throw new RuntimeException('Tahun ajaran ini sudah ditutup.');
            }

            $jumlahArsip = 0;

            Santri::query()
                ->whereIn('status', ['aktif', 'lulus'])
                ->orderBy('id')
                ->chunkById(200, function ($daftarSantri) use ($tahunAjaran, &$jumlahArsip) {
                    foreach ($daftarSantri as $santri) {
                        $this->arsipkanSantri($santri, $tahunAjaran);
                        $jumlahArsip++;
                    }
                });

            $tahunAjaran->ditutup_pada = now();
            $tahunAjaran->aktif = false;
            $tahunAjaran->save();

            $berikutnya = TahunAjaran::query()
                ->where('id', '!=', $tahunAjaran->id)
                ->whereNull('ditutup_pada')
                ->whereDate('tanggal_mulai', '>', $tahunAjaran->tanggal_mulai)
                ->orderBy('tanggal_mulai')
                ->first();

            if ($berikutnya) {
                TahunAjaran::query()->update(['aktif' => false]);
                $berikutnya->aktif = true;
                $berikutnya->save();
            }

            $this->audit->catat('tutup_tahun_ajaran', $tahunAjaran, null, [
                'tahun' => $tahunAjaran->nama,
                'jumlah_arsip' => $jumlahArsip,
                'tahun_berikutnya' => $berikutnya?->nama,
                'oleh' => $user?->email,
            ], $user?->id);

            return ['jumlah_arsip' => $jumlahArsip, 'tahun_berikutnya' => $berikutnya?->nama];
        });
    }

    private function arsipkanSantri(Santri $santri, TahunAjaran $tahunAjaran): ArsipTahunan
    {
        $pelanggaran = Pelanggaran::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('status', '!=', 'dibatalkan')
            ->with('kategori')
            ->get();

        $sp = SuratPeringatan::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('status', 'terbit')
            ->get();

        $arsip = ArsipTahunan::updateOrCreate(
            ['santri_id' => $santri->id, 'tahun_ajaran_id' => $tahunAjaran->id],
            [
                'total_poin' => (int) $pelanggaran->sum('poin'),
                'jumlah_pelanggaran' => $pelanggaran->count(),
                'jumlah_sp' => $sp->count(),
                'sp_tertinggi' => (int) ($sp->max('level') ?? 0),
                'ringkasan' => [
                    'ringan' => (int) $pelanggaran->where('tingkat', 'ringan')->sum('poin'),
                    'sedang' => (int) $pelanggaran->where('tingkat', 'sedang')->sum('poin'),
                    'berat' => (int) $pelanggaran->where('tingkat', 'berat')->sum('poin'),
                    'daftar_pelanggaran' => $pelanggaran->map(fn (Pelanggaran $p) => [
                        'tanggal' => $p->tanggal?->toDateString(),
                        'kategori' => $p->kategori?->nama,
                        'tingkat' => $p->tingkat,
                        'poin' => $p->poin,
                    ])->all(),
                    'nomor_surat' => $sp->pluck('nomor_surat')->all(),
                ],
                'diarsipkan_pada' => now(),
            ]
        );

        // Reset metrik tahun berjalan; akumulasi mondok dihitung ulang dan tetap tersimpan.
        $santri->poin_tahun_ini = 0;
        $santri->sp_level_aktif = 0;
        $santri->poin_akumulasi = $this->poin->poinAkumulasi($santri);
        $santri->save();

        return $arsip;
    }
}

<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\SpPersetujuan;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SuratPeringatanService
{
    public function __construct(
        private PoinService $poin,
        private AuditService $audit,
    ) {}

    /**
     * Rekomendasi SP untuk satu santri pada tahun ajaran aktif.
     * Level rekomendasi = level tertinggi yang dicapai poin tahun berjalan,
     * sehingga lonjakan poin langsung merekomendasikan SP3, bukan SP1.
     */
    public function rekomendasi(Santri $santri, ?TahunAjaran $tahunAjaran = null): ?array
    {
        $tahunAjaran ??= TahunAjaran::aktif();

        if (! $tahunAjaran) {
            return null;
        }

        $poin = $this->poin->poinTahunAjaran($santri, $tahunAjaran);
        $levelPoin = $this->poin->levelUntukPoin($poin);
        $levelTerbit = $this->levelTerbit($santri, $tahunAjaran);

        $berjalan = SuratPeringatan::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->whereIn('status', ['draft', 'menunggu_keamanan', 'menunggu_pengasuh'])
            ->orderByDesc('level')
            ->first();

        $level = max($levelPoin, (int) ($berjalan?->level ?? 0));

        $status = match (true) {
            $level < 1 => 'belum_cukup',
            $level <= $levelTerbit => 'sudah_terbit',
            $berjalan && $berjalan->level >= $level && $berjalan->status === 'draft' => 'perlu_diproses',
            $berjalan && $berjalan->level >= $level => 'menunggu_persetujuan',
            default => 'perlu_diproses',
        };

        return [
            'santri' => $santri,
            'tahun_ajaran' => $tahunAjaran,
            'poin' => $poin,
            'level' => $level,
            'level_poin' => $levelPoin,
            'level_terbit' => $levelTerbit,
            'ambang' => $this->poin->ambangLevel($level),
            'status' => $status,
            'sp' => $berjalan,
            'bisa_diproses' => $status === 'perlu_diproses',
        ];
    }

    /**
     * Buat atau naikkan draf SP ke level tertinggi yang dicapai poin.
     * Satu draf yang belum diajukan akan dinaikkan levelnya, bukan digandakan.
     */
    public function buatRekomendasi(Santri $santri, ?User $user = null, ?string $alasan = null): ?SuratPeringatan
    {
        $tahunAjaran = TahunAjaran::aktif();

        if (! $tahunAjaran) {
            return null;
        }

        $poinTahunIni = $this->poin->poinTahunAjaran($santri, $tahunAjaran);
        $level = $this->poin->levelUntukPoin($poinTahunIni);

        if ($level < 1 || $level <= $this->levelTerbit($santri, $tahunAjaran)) {
            return null;
        }

        $berjalan = SuratPeringatan::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->whereIn('status', ['draft', 'menunggu_keamanan', 'menunggu_pengasuh'])
            ->orderByDesc('level')
            ->first();

        if ($berjalan && $berjalan->level >= $level) {
            return $berjalan;
        }

        $data = [
            'level' => $level,
            'poin_pemicu' => $this->poin->ambangLevel($level),
            'poin_tahun_ini' => $poinTahunIni,
            'poin_akumulasi' => $this->poin->poinAkumulasi($santri),
            'alasan' => $alasan ?? 'Rekomendasi otomatis: poin tahun ajaran berjalan mencapai ambang SP '.$level.'.',
        ];

        // Draf yang belum diajukan dinaikkan ke level tertinggi supaya tidak ada dua draf.
        if ($berjalan && $berjalan->status === 'draft') {
            $berjalan->fill($data)->save();

            return $berjalan;
        }

        return SuratPeringatan::create($data + [
            'santri_id' => $santri->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => 'draft',
            'dibuat_oleh' => $user?->id,
        ]);
    }

    /**
     * Proses rekomendasi menjadi draf SP oleh pihak berwenang.
     */
    public function prosesRekomendasi(Santri $santri, User $user): ?SuratPeringatan
    {
        return DB::transaction(fn () => $this->buatRekomendasi(
            $santri,
            $user,
            'Diproses dari rekomendasi SP otomatis tanggal '.now()->format('d/m/Y').'.'
        ));
    }

    /** Ajukan SP ke antrean verifikasi Keamanan. */
    public function ajukan(SuratPeringatan $sp, User $user, ?string $catatan = null, bool $eskalasi = false): SuratPeringatan
    {
        return DB::transaction(function () use ($sp, $user, $catatan, $eskalasi) {
            /** @var SuratPeringatan $sp */
            $sp = SuratPeringatan::query()->whereKey($sp->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($sp->status, ['draft', 'ditolak'], true)) {
                throw new RuntimeException('SP ini sudah diajukan dan tidak bisa diajukan ulang.');
            }

            $dari = $sp->status;
            $sp->status = 'menunggu_keamanan';
            $sp->diajukan_pada = now();
            $sp->catatan_penolakan = null;
            $sp->save();

            if ($catatan) {
                $sp->alasan = trim(($sp->alasan ? $sp->alasan."\n" : '').$catatan);
                $sp->save();
            }

            $this->catatLog($sp, $user, $eskalasi ? 'eskalasi' : 'diajukan', $dari, $sp->status, $catatan);
            $this->audit->catat(($eskalasi ? 'eskalasi_sp' : 'ajukan_sp'), $sp, null, null, $user->id);

            return $sp;
        });
    }

    /** Eskalasi dari ustaz: buat rekomendasi (bila perlu) lalu ajukan. */
    public function eskalasi(Santri $santri, User $user, string $alasan): ?SuratPeringatan
    {
        return DB::transaction(function () use ($santri, $user, $alasan) {
            $sp = $this->buatRekomendasi($santri, $user, 'Eskalasi ustaz: '.$alasan);

            if (! $sp) {
                // Bila rekomendasi otomatis sudah ada, pakai SP terakhir yang masih draft.
                $sp = SuratPeringatan::query()
                    ->where('santri_id', $santri->id)
                    ->where('status', 'draft')
                    ->orderByDesc('id')
                    ->first();
            }

            if (! $sp) {
                return null;
            }

            return $this->ajukan($sp, $user, $alasan, true);
        });
    }

    /** Verifikasi awal oleh Keamanan. */
    public function verifikasi(SuratPeringatan $sp, User $user, ?string $catatan = null): SuratPeringatan
    {
        return DB::transaction(function () use ($sp, $user, $catatan) {
            $sp = SuratPeringatan::query()->whereKey($sp->getKey())->lockForUpdate()->firstOrFail();

            if (! $sp->menungguKeamanan()) {
                throw new RuntimeException('SP ini tidak berada pada tahap verifikasi Keamanan.');
            }

            $sp->status = 'menunggu_pengasuh';
            $sp->diverifikasi_oleh = $user->id;
            $sp->diverifikasi_pada = now();
            $sp->catatan_keamanan = $catatan;
            $sp->save();

            $this->catatLog($sp, $user, 'verifikasi', 'menunggu_keamanan', $sp->status, $catatan);
            $this->audit->catat('verifikasi_sp', $sp, null, null, $user->id);

            return $sp;
        });
    }

    /** Approval final oleh Pengasuh: SP resmi terbit dan mendapat nomor surat. */
    public function setujui(SuratPeringatan $sp, User $user, ?string $catatan = null): SuratPeringatan
    {
        return DB::transaction(function () use ($sp, $user, $catatan) {
            $sp = SuratPeringatan::query()->whereKey($sp->getKey())->lockForUpdate()->firstOrFail();

            if (! $sp->menungguPengasuh()) {
                throw new RuntimeException('SP ini belum diverifikasi Keamanan.');
            }

            if (! $sp->nomor_surat) {
                $sp->nomor_surat = $this->nomorBerikutnya($sp->tahun_ajaran_id, $sp->level);
            }

            $sp->status = 'terbit';
            $sp->disetujui_oleh = $user->id;
            $sp->disetujui_pada = now();
            $sp->tanggal_terbit = now()->toDateString();
            $sp->catatan_pengasuh = $catatan;
            $sp->save();

            $santri = $sp->santri;
            if ($santri && $sp->level > (int) $santri->sp_level_aktif) {
                $santri->sp_level_aktif = $sp->level;
                $santri->save();
            }

            $this->catatLog($sp, $user, 'approval', 'menunggu_pengasuh', $sp->status, $catatan);
            $this->audit->catat('terbitkan_sp', $sp, null, null, $user->id);

            return $sp;
        });
    }

    public function tolak(SuratPeringatan $sp, User $user, string $alasan): SuratPeringatan
    {
        return DB::transaction(function () use ($sp, $user, $alasan) {
            $sp = SuratPeringatan::query()->whereKey($sp->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($sp->status, ['menunggu_keamanan', 'menunggu_pengasuh'], true)) {
                throw new RuntimeException('SP ini tidak bisa ditolak pada tahap ini.');
            }

            $dari = $sp->status;
            $sp->status = 'ditolak';
            $sp->catatan_penolakan = $alasan;
            $sp->save();

            $this->catatLog($sp, $user, 'penolakan', $dari, $sp->status, $alasan);
            $this->audit->catat('tolak_sp', $sp, null, ['alasan' => $alasan], $user->id);

            return $sp;
        });
    }

    public function batalkan(SuratPeringatan $sp, User $user, ?string $alasan = null): SuratPeringatan
    {
        return DB::transaction(function () use ($sp, $user, $alasan) {
            $sp = SuratPeringatan::query()->whereKey($sp->getKey())->lockForUpdate()->firstOrFail();
            $dari = $sp->status;

            $sp->status = 'dibatalkan';
            $sp->save();

            $this->catatLog($sp, $user, 'pembatalan', $dari, $sp->status, $alasan);
            $this->audit->catat('batalkan_sp', $sp, null, ['alasan' => $alasan], $user->id);

            return $sp;
        });
    }

    /** Nomor surat berurutan per tahun ajaran. */
    public function nomorBerikutnya(int $tahunAjaranId, int $level): string
    {
        $format = Pengaturan::teks('format_nomor_surat', 'SP-{level}/{urut}/PP-{pondok}/{tahun_ajaran}');
        $tahun = TahunAjaran::find($tahunAjaranId);

        $urut = SuratPeringatan::query()
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereNotNull('nomor_surat')
            ->count() + 1;

        $buat = fn (int $nomor) => str_replace(
            ['{level}', '{urut}', '{tahun}', '{tahun_ajaran}', '{pondok}'],
            [
                $level,
                str_pad((string) $nomor, 3, '0', STR_PAD_LEFT),
                now()->format('Y'),
                str_replace('/', '-', (string) ($tahun?->nama ?? now()->format('Y'))),
                $this->kodePondok(),
            ],
            $format
        );

        $nomorSurat = $buat($urut);

        // Pastikan nomor tidak bentrok dengan tahun ajaran lain.
        while (SuratPeringatan::query()->where('nomor_surat', $nomorSurat)->exists()) {
            $urut++;
            $nomorSurat = $buat($urut);
        }

        return $nomorSurat;
    }

    /** Kode pondok dari pengaturan nama_pondok, misal "Al-Hikmah" menjadi ALHIKMAH. */
    public function kodePondok(): string
    {
        $nama = Pengaturan::teks('nama_pondok', 'Pondok Pesantren');
        $kode = strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '', $nama));
        $kode = (string) preg_replace('/^(PONDOK)?(PESANTREN)?/', '', $kode);

        return $kode !== '' ? $kode : 'PONPES';
    }

    /** Level SP tertinggi yang sudah terbit pada tahun ajaran ini. */
    private function levelTerbit(Santri $santri, TahunAjaran $tahunAjaran): int
    {
        return (int) SuratPeringatan::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('status', 'terbit')
            ->max('level');
    }

    private function catatLog(
        SuratPeringatan $sp,
        ?User $user,
        string $aksi,
        ?string $dari,
        ?string $ke,
        ?string $catatan
    ): void {
        SpPersetujuan::create([
            'surat_peringatan_id' => $sp->id,
            'user_id' => $user?->id,
            'aksi' => $aksi,
            'dari_status' => $dari,
            'ke_status' => $ke,
            'catatan' => $catatan,
            'created_at' => now(),
        ]);
    }
}

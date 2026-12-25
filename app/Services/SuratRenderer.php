<?php

namespace App\Services;

use App\Models\Pelanggaran;
use App\Models\Pengaturan;
use App\Models\SuratPeringatan;
use App\Models\TemplateSurat;
use Illuminate\Support\Carbon;

class SuratRenderer
{
    /** Siapkan data untuk tampilan & PDF surat SP. */
    public function data(SuratPeringatan $sp): array
    {
        $santri = $sp->santri;
        $template = TemplateSurat::aktif() ?? $this->templateCadangan();
        $tahunAjaran = $sp->tahunAjaran;

        $pelanggaran = Pelanggaran::query()
            ->where('santri_id', $sp->santri_id)
            ->where('tahun_ajaran_id', $sp->tahun_ajaran_id)
            ->where('status', '!=', 'dibatalkan')
            ->with('kategori')
            ->orderBy('tanggal')
            ->get();

        $tanggal = $sp->tanggal_terbit ?? Carbon::now();

        // Nilai dari data santri di-escape agar aman ditampilkan sebagai HTML.
        $variabel = [
            '{{nama_santri}}' => e((string) $santri?->nama),
            '{{nis}}' => e((string) $santri?->nis),
            '{{jenjang}}' => e((string) $santri?->jenjang?->nama),
            '{{kamar}}' => e(trim(($santri?->kamar ?? '').' '.($santri?->asrama ?? '')) ?: '-'),
            '{{poin_tahun_ini}}' => (string) $sp->poin_tahun_ini,
            '{{poin_akumulasi}}' => (string) $sp->poin_akumulasi,
            '{{level_sp}}' => 'SP '.$sp->level,
            '{{nomor_surat}}' => e((string) ($sp->nomor_surat ?? '-')),
            '{{tanggal}}' => e($tanggal->translatedFormat('d F Y')),
            '{{tahun_ajaran}}' => e((string) $tahunAjaran?->nama),
            '{{nama_pondok}}' => e(Pengaturan::teks('nama_pondok', 'Pondok Pesantren')),
            '{{alamat_pondok}}' => e(Pengaturan::teks('alamat_pondok', '')),
            '{{ringkasan_pelanggaran}}' => $this->ringkasanPelanggaran($pelanggaran),
        ];

        $ganti = fn (?string $teks) => str_replace(array_keys($variabel), array_values($variabel), (string) $teks);

        return [
            'sp' => $sp,
            'santri' => $santri,
            'template' => $template,
            'kop' => $ganti($template->kop),
            'isi' => $ganti($template->isi),
            'catatan_kaki' => $ganti($template->catatan_kaki),
            'tanggal' => $tanggal,
            'pelanggaran' => $pelanggaran,
            'nama_keamanan' => $template->nama_keamanan ?: 'Keamanan Pondok',
            'jabatan_keamanan' => $template->jabatan_keamanan ?: 'Kepala Keamanan',
            'nama_pengasuh' => $template->nama_pengasuh ?: 'Pengasuh Pondok',
            'jabatan_pengasuh' => $template->jabatan_pengasuh ?: 'Pengasuh',
        ];
    }

    private function ringkasanPelanggaran($pelanggaran): string
    {
        if ($pelanggaran->isEmpty()) {
            return '-';
        }

        return $pelanggaran
            ->map(fn (Pelanggaran $p) => e($p->tanggal?->format('d/m/Y')).' - '.e($p->kategori?->nama ?? 'Pelanggaran').' ('.$p->poin.' poin)')
            ->implode('<br>');
    }

    private function templateCadangan(): TemplateSurat
    {
        return new TemplateSurat([
            'nama' => 'Template bawaan',
            'kop' => '{{nama_pondok}}<br>{{alamat_pondok}}',
            'isi' => "Yang bertanda tangan di bawah ini menetapkan Surat Peringatan {{level_sp}} kepada:\n\nNama santri: {{nama_santri}}\nNIS: {{nis}}\nJenjang: {{jenjang}}\nKamar: {{kamar}}\n\nPoin tahun ajaran berjalan: {{poin_tahun_ini}}\nPoin akumulasi: {{poin_akumulasi}}\n\nPelanggaran pemicu:\n{{ringkasan_pelanggaran}}",
            'jabatan_keamanan' => 'Kepala Keamanan',
            'jabatan_pengasuh' => 'Pengasuh',
        ]);
    }

    /** Ubah teks biasa menjadi HTML aman (baris baru jadi <br>, teks di-escape). */
    public function keHtml(?string $teks): string
    {
        return nl2br(e((string) $teks), false);
    }
}

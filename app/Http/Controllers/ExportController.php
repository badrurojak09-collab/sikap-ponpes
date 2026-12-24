<?php

namespace App\Http\Controllers;

use App\Models\Jenjang;
use App\Models\Pelanggaran;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Services\ExportService;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function __construct(private ExportService $export) {}

    public function pelanggaran(Request $request, string $format)
    {
        abort_unless(in_array($format, ['xlsx', 'csv'], true), 404);

        $tahunAjaran = TahunAjaran::find($request->integer('tahun_ajaran_id')) ?? TahunAjaran::aktif();
        $jenjangId = $request->integer('jenjang_id') ?: null;

        $baris = Pelanggaran::query()
            ->with(['santri.jenjang', 'kategori', 'tahunAjaran'])
            ->where('status', '!=', 'dibatalkan')
            ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
            ->when($jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $jenjangId)))
            ->orderBy('tanggal')
            ->get();

        $header = ['Tanggal', 'NIS', 'Nama Santri', 'Jenjang', 'Kategori', 'Tingkat', 'Poin', 'Tahun Ajaran', 'Status'];

        $data = $baris->map(fn (Pelanggaran $p) => [
            $p->tanggal?->format('d/m/Y'),
            $p->santri?->nis,
            $p->santri?->nama,
            $p->santri?->jenjang?->nama,
            $p->kategori?->nama,
            $p->labelTingkat(),
            $p->poin,
            $p->tahunAjaran?->nama,
            $p->status,
        ])->all();

        $nama = 'Pelanggaran-'.str_replace('/', '-', (string) ($tahunAjaran?->nama ?? 'semua')).'.'.$format;

        return $format === 'xlsx'
            ? $this->export->xlsx($nama, 'Pelanggaran', $header, $data)
            : $this->export->csv($nama, $header, $data);
    }

    public function santri(Request $request, string $format)
    {
        abort_unless(in_array($format, ['xlsx', 'csv'], true), 404);

        $jenjangId = $request->integer('jenjang_id') ?: null;

        $baris = Santri::query()
            ->with('jenjang')
            ->when($jenjangId, fn ($q) => $q->where('jenjang_id', $jenjangId))
            ->orderBy('nama')
            ->get();

        $header = ['NIS', 'Nama', 'Jenjang', 'Tahun Masuk', 'Status', 'Kamar', 'Nama Wali', 'Poin Tahun Ini', 'Poin Akumulasi', 'SP Aktif'];

        $data = $baris->map(fn (Santri $s) => [
            $s->nis,
            $s->nama,
            $s->jenjang?->nama,
            $s->tahun_masuk,
            $s->labelStatus(),
            trim(($s->kamar ?? '').' '.($s->asrama ?? '')),
            $s->nama_wali ?? '-',
            $s->poin_tahun_ini,
            $s->poin_akumulasi,
            $s->sp_level_aktif > 0 ? 'SP '.$s->sp_level_aktif : '-',
        ])->all();

        $jenjang = $jenjangId ? Jenjang::find($jenjangId)?->kode : 'semua';
        $nama = 'Data-Santri-'.$jenjang.'.'.$format;

        return $format === 'xlsx'
            ? $this->export->xlsx($nama, 'Data Santri', $header, $data)
            : $this->export->csv($nama, $header, $data);
    }

    public function surat(Request $request, string $format)
    {
        abort_unless(in_array($format, ['xlsx', 'csv'], true), 404);

        $baris = SuratPeringatan::query()
            ->with(['santri.jenjang', 'tahunAjaran'])
            ->where('status', 'terbit')
            ->when($request->filled('tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $request->integer('tahun_ajaran_id')))
            ->orderByDesc('id')
            ->get();

        $header = ['Nomor Surat', 'Tanggal Terbit', 'NIS', 'Nama Santri', 'Jenjang', 'Level', 'Poin Tahun Ini', 'Poin Akumulasi', 'Tahun Ajaran'];

        $data = $baris->map(fn (SuratPeringatan $sp) => [
            $sp->nomor_surat,
            $sp->tanggal_terbit?->format('d/m/Y'),
            $sp->santri?->nis,
            $sp->santri?->nama,
            $sp->santri?->jenjang?->nama,
            'SP '.$sp->level,
            $sp->poin_tahun_ini,
            $sp->poin_akumulasi,
            $sp->tahunAjaran?->nama,
        ])->all();

        $nama = 'Rekap-SP.'.$format;

        return $format === 'xlsx'
            ? $this->export->xlsx($nama, 'Rekap SP', $header, $data)
            : $this->export->csv($nama, $header, $data);
    }
}

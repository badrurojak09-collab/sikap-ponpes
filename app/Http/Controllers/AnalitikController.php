<?php

namespace App\Http\Controllers;

use App\Models\Jenjang;
use App\Models\Pelanggaran;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Services\PoinService;
use Illuminate\Http\Request;

class AnalitikController extends Controller
{
    public function __construct(private PoinService $poin) {}

    public function index(Request $request)
    {
        $tahunAjaran = TahunAjaran::find($request->integer('tahun_ajaran_id')) ?? TahunAjaran::aktif();
        $jenjangId = $request->integer('jenjang_id') ?: null;
        $jenjang = Jenjang::orderBy('urutan')->get();

        $dasar = Pelanggaran::query()
            ->where('status', '!=', 'dibatalkan')
            ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
            ->when($jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $jenjangId)));

        $komposisi = ['ringan' => 0, 'sedang' => 0, 'berat' => 0];
        foreach ((clone $dasar)->selectRaw('tingkat, COUNT(*) as jumlah')->groupBy('tingkat')->get() as $baris) {
            $komposisi[$baris->tingkat] = (int) $baris->jumlah;
        }

        $total = array_sum($komposisi);
        $persentase = [];
        foreach ($komposisi as $kunci => $nilai) {
            $persentase[$kunci] = $total > 0 ? round($nilai / $total * 100, 1) : 0.0;
        }

        $grafikKomposisi = [
            ['label' => 'Ringan', 'nilai' => $komposisi['ringan'], 'warna' => '#047857'],
            ['label' => 'Sedang', 'nilai' => $komposisi['sedang'], 'warna' => '#d4af37'],
            ['label' => 'Berat', 'nilai' => $komposisi['berat'], 'warna' => '#dc2626'],
        ];

        $perJenjang = $jenjang->map(fn (Jenjang $j) => [
            'nama' => $j->nama,
            'jumlah' => (clone $dasar)->whereHas('santri', fn ($s) => $s->where('jenjang_id', $j->id))->count(),
            'santri' => Santri::aktif()->where('jenjang_id', $j->id)->count(),
        ]);

        $tren = $jenjang->values()->map(function (Jenjang $j, int $i) use ($tahunAjaran) {
            return [
                'nama' => $j->nama,
                'warna' => ['#047857', '#d4af37', '#0284c7'][$i % 3],
                'nilai' => collect(range(0, 5))->map(function ($mundur) use ($j, $tahunAjaran) {
                    $awal = now()->subMonths(5 - $mundur)->startOfMonth();

                    return Pelanggaran::query()
                        ->where('status', '!=', 'dibatalkan')
                        ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
                        ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
                        ->whereHas('santri', fn ($s) => $s->where('jenjang_id', $j->id))
                        ->count();
                })->all(),
            ];
        })->all();

        $grafikTren = [
            'labels' => collect(range(0, 5))->map(fn ($m) => now()->subMonths(5 - $m)->translatedFormat('M Y'))->all(),
            'seri' => $tren,
        ];

        $spAktif = SuratPeringatan::query()
            ->with('santri.jenjang')
            ->where('status', 'terbit')
            ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
            ->when($jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $jenjangId)))
            ->orderByDesc('level')
            ->limit(10)
            ->get();

        $kategoriTeratas = (clone $dasar)
            ->selectRaw('kategori_id, COUNT(*) as jumlah, SUM(poin) as total_poin')
            ->groupBy('kategori_id')
            ->orderByDesc('jumlah')
            ->with('kategori')
            ->limit(8)
            ->get();

        return view('analitik.index', [
            'komposisi' => $komposisi,
            'persentase' => $persentase,
            'grafikKomposisi' => $grafikKomposisi,
            'grafikTren' => $grafikTren,
            'perJenjang' => $perJenjang,
            'spAktif' => $spAktif,
            'kategoriTeratas' => $kategoriTeratas,
            'berisiko' => $this->poin->mendekatiAmbang(10, $jenjangId),
            'jenjang' => $jenjang,
            'daftarTahun' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
            'tahunAjaran' => $tahunAjaran,
            'jenjangId' => $jenjangId,
        ]);
    }
}

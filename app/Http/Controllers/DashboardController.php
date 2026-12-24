<?php

namespace App\Http\Controllers;

use App\Models\Jenjang;
use App\Models\Pelanggaran;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Services\PoinService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private PoinService $poin) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isWali()) {
            return redirect()->route('wali.dashboard');
        }

        $tahunAjaran = $request->filled('tahun_ajaran_id')
            ? TahunAjaran::find($request->integer('tahun_ajaran_id'))
            : TahunAjaran::aktif();

        $tahunAjaran ??= TahunAjaran::orderByDesc('tanggal_mulai')->first();
        $jenjangId = $request->integer('jenjang_id') ?: null;

        $jenjang = Jenjang::orderBy('urutan')->get();
        $daftarTahun = TahunAjaran::orderByDesc('tanggal_mulai')->get();

        $dasarPelanggaran = Pelanggaran::query()
            ->where('status', '!=', 'dibatalkan')
            ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
            ->when($jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $jenjangId)));

        $kpi = [
            'santri_aktif' => Santri::aktif()->jenjang($jenjangId)->count(),
            'pelanggaran' => (clone $dasarPelanggaran)->count(),
            'sp1' => $this->hitungSp(1, $tahunAjaran?->id, $jenjangId),
            'sp2' => $this->hitungSp(2, $tahunAjaran?->id, $jenjangId),
            'sp3' => $this->hitungSp(3, $tahunAjaran?->id, $jenjangId),
            'menunggu' => SuratPeringatan::query()
                ->whereIn('status', ['menunggu_keamanan', 'menunggu_pengasuh'])
                ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
                ->when($jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $jenjangId)))
                ->count(),
        ];

        $komposisi = ['ringan' => 0, 'sedang' => 0, 'berat' => 0];
        foreach ((clone $dasarPelanggaran)->selectRaw('tingkat, COUNT(*) as jumlah')->groupBy('tingkat')->get() as $baris) {
            $komposisi[$baris->tingkat] = (int) $baris->jumlah;
        }

        $grafikKomposisi = [
            ['label' => 'Ringan', 'nilai' => $komposisi['ringan'], 'warna' => '#047857'],
            ['label' => 'Sedang', 'nilai' => $komposisi['sedang'], 'warna' => '#d4af37'],
            ['label' => 'Berat', 'nilai' => $komposisi['berat'], 'warna' => '#dc2626'],
        ];

        // Tren pelanggaran per bulan dan per jenjang.
        $bulan = collect(range(0, 5))
            ->map(fn ($i) => now()->subMonths(5 - $i)->startOfMonth());

        $tren = [];
        foreach ($jenjang as $item) {
            $tren[$item->id] = [
                'nama' => $item->nama,
                'warna' => ['#047857', '#d4af37', '#0284c7', '#7c3aed'][count($tren) % 4],
                'nilai' => $bulan->map(function ($awal) use ($item, $tahunAjaran, $jenjangId) {
                    if ($jenjangId && $jenjangId !== $item->id) {
                        return 0;
                    }

                    return Pelanggaran::query()
                        ->where('status', '!=', 'dibatalkan')
                        ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
                        ->whereBetween('tanggal', [$awal->copy()->startOfMonth()->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
                        ->whereHas('santri', fn ($s) => $s->where('jenjang_id', $item->id))
                        ->count();
                })->all(),
            ];
        }

        $grafikTren = [
            'labels' => $bulan->map(fn ($b) => $b->translatedFormat('M Y'))->all(),
            'seri' => array_values($tren),
        ];

        $berisiko = $this->poin->mendekatiAmbang(8, $jenjangId);

        $spTerbaru = SuratPeringatan::query()
            ->with(['santri.jenjang'])
            ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
            ->when($jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $jenjangId)))
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        return view('dashboard', compact(
            'kpi', 'komposisi', 'grafikKomposisi', 'grafikTren', 'berisiko',
            'spTerbaru', 'jenjang', 'daftarTahun', 'tahunAjaran', 'jenjangId'
        ));
    }

    private function hitungSp(int $level, ?int $tahunAjaranId, ?int $jenjangId): int
    {
        return SuratPeringatan::query()
            ->where('level', $level)
            ->where('status', 'terbit')
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->when($jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $jenjangId)))
            ->count();
    }
}

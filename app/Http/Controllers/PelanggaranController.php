<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePelanggaranRequest;
use App\Models\Jenjang;
use App\Models\KategoriPelanggaran;
use App\Models\Pelanggaran;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Services\PelanggaranService;
use App\Services\SuratPeringatanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PelanggaranController extends Controller
{
    public function __construct(
        private PelanggaranService $service,
        private SuratPeringatanService $surat,
    ) {}

    public function index()
    {
        Gate::authorize('viewAny', Pelanggaran::class);

        return view('pelanggaran.index', [
            'jenjang' => Jenjang::orderBy('urutan')->get(),
            'daftarTahun' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
            'tahunAktif' => TahunAjaran::aktif(),
        ]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Pelanggaran::class);

        return view('pelanggaran.create', [
            'santri' => Santri::aktif()->with('jenjang')->orderBy('nama')->get(),
            'kategori' => KategoriPelanggaran::where('aktif', true)->orderBy('tingkat')->orderBy('nama')->get(),
            'daftarTahun' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
            'tahunAktif' => TahunAjaran::aktif(),
            'santriTerpilih' => $request->integer('santri'),
        ]);
    }

    public function store(StorePelanggaranRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('bukti')) {
            $data['bukti_path'] = $request->file('bukti')->store('bukti-pelanggaran', 'public');
        }

        $pelanggaran = $this->service->catat($data, $request->user());

        return redirect()
            ->route('pelanggaran.show', $pelanggaran)
            ->with('sukses', 'Pelanggaran dicatat. Poin santri sudah diperbarui.');
    }

    public function show(Pelanggaran $pelanggaran)
    {
        Gate::authorize('view', $pelanggaran);

        $pelanggaran->load(['santri.jenjang', 'kategori', 'tahunAjaran', 'pencatat']);

        return view('pelanggaran.show', [
            'pelanggaran' => $pelanggaran,
            'rekomendasi' => $this->surat->rekomendasi($pelanggaran->santri),
        ]);
    }

    public function ubahPoin(Request $request, Pelanggaran $pelanggaran)
    {
        Gate::authorize('overridePoin', $pelanggaran);

        $data = $request->validate([
            'poin' => ['required', 'integer', 'min:0', 'max:500'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->ubahPoin($pelanggaran, (int) $data['poin'], $request->user(), $data['alasan'] ?? null);

        return back()->with('sukses', 'Poin pelanggaran diperbarui dan tercatat di audit log.');
    }

    public function batalkan(Request $request, Pelanggaran $pelanggaran)
    {
        Gate::authorize('delete', $pelanggaran);

        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:500']]);

        $this->service->batalkan($pelanggaran, $request->user(), $data['alasan'] ?? null);

        return back()->with('sukses', 'Pelanggaran dibatalkan dan poin santri dihitung ulang.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Jenjang;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Services\SuratPeringatanService;
use App\Services\SuratRenderer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class SuratPeringatanController extends Controller
{
    public function __construct(
        private SuratPeringatanService $service,
        private SuratRenderer $renderer,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', SuratPeringatan::class);

        $daftar = SuratPeringatan::query()
            ->with(['santri.jenjang', 'tahunAjaran'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->integer('level')))
            ->when($request->filled('jenjang_id'), fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $request->integer('jenjang_id'))))
            ->when($request->filled('tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $request->integer('tahun_ajaran_id')))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = '%'.$request->string('cari').'%';
                $q->where(fn ($sub) => $sub->where('nomor_surat', 'like', $cari)
                    ->orWhereHas('santri', fn ($s) => $s->where('nama', 'like', $cari)->orWhere('nis', 'like', $cari)));
            })
            ->orderByRaw("CASE status WHEN 'menunggu_keamanan' THEN 1 WHEN 'menunggu_pengasuh' THEN 2 WHEN 'draft' THEN 3 WHEN 'terbit' THEN 4 WHEN 'ditolak' THEN 5 ELSE 6 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sp.index', [
            'daftar' => $daftar,
            'jenjang' => Jenjang::orderBy('urutan')->get(),
            'daftarTahun' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
            'statusOpsi' => SuratPeringatan::STATUS,
        ]);
    }

    public function show(SuratPeringatan $sp)
    {
        Gate::authorize('view', $sp);

        $sp->load(['santri.jenjang', 'tahunAjaran', 'persetujuan.user', 'pembuat', 'verifikator', 'penyetuju']);

        return view('sp.show', [
            'sp' => $sp,
            'pelanggaran' => $sp->santri->pelanggaran()
                ->where('tahun_ajaran_id', $sp->tahun_ajaran_id)
                ->where('status', '!=', 'dibatalkan')
                ->with('kategori')
                ->orderBy('tanggal')
                ->get(),
            'sanksi' => $sp->santri->sanksi()->where('surat_peringatan_id', $sp->id)->get(),
        ]);
    }

    public function ajukan(Request $request, SuratPeringatan $sp)
    {
        Gate::authorize('ajukan', $sp);

        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->jalankan(
            fn () => $this->service->ajukan($sp, $request->user(), $data['catatan'] ?? null),
            'SP diajukan ke Keamanan untuk verifikasi.'
        );
    }

    public function verifikasi(Request $request, SuratPeringatan $sp)
    {
        Gate::authorize('verifikasi', $sp);

        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->jalankan(
            fn () => $this->service->verifikasi($sp, $request->user(), $data['catatan'] ?? null),
            'SP diverifikasi Keamanan. Menunggu approval Pengasuh.'
        );
    }

    public function setujui(Request $request, SuratPeringatan $sp)
    {
        Gate::authorize('setujui', $sp);

        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->jalankan(
            fn () => $this->service->setujui($sp, $request->user(), $data['catatan'] ?? null),
            'SP resmi diterbitkan dan mendapat nomor surat.'
        );
    }

    public function tolak(Request $request, SuratPeringatan $sp)
    {
        Gate::authorize('tolak', $sp);

        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:1000']], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        return $this->jalankan(
            fn () => $this->service->tolak($sp, $request->user(), $data['alasan']),
            'SP ditolak.'
        );
    }

    public function batalkan(Request $request, SuratPeringatan $sp)
    {
        Gate::authorize('batalkan', $sp);

        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:1000']]);

        return $this->jalankan(
            fn () => $this->service->batalkan($sp, $request->user(), $data['alasan'] ?? null),
            'SP dibatalkan.'
        );
    }

    public function eskalasi(Request $request, Santri $santri)
    {
        abort_unless($request->user()->isUstaz() || $request->user()->isAdmin(), 403);

        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:1000']], [
            'alasan.required' => 'Alasan eskalasi wajib diisi.',
        ]);

        $sp = $this->service->eskalasi($santri, $request->user(), $data['alasan']);

        if (! $sp) {
            return back()->with('galat', 'Belum ada rekomendasi SP yang bisa diajukan. Poin santri mungkin belum mencapai ambang.');
        }

        return redirect()
            ->route('sp.show', $sp)
            ->with('sukses', 'Eskalasi SP diajukan dan menunggu verifikasi Keamanan.');
    }

    /** Proses rekomendasi SP otomatis menjadi draf SP. */
    public function prosesRekomendasi(Request $request, Santri $santri)
    {
        Gate::authorize('view', $santri);

        $sp = $this->service->prosesRekomendasi($santri, $request->user());

        if (! $sp) {
            return back()->with('galat', 'Belum ada level SP baru yang perlu diproses. Poin belum mencapai ambang berikutnya atau SP sudah terbit.');
        }

        return redirect()
            ->route('sp.show', $sp)
            ->with('sukses', 'Draf SP '.$sp->level.' siap diajukan. Lanjutkan ke verifikasi Keamanan.');
    }

    public function cetak(SuratPeringatan $sp)
    {
        Gate::authorize('cetak', $sp);

        return view('sp.surat', $this->renderer->data($sp) + ['modeCetak' => true]);
    }

    public function pdf(SuratPeringatan $sp)
    {
        Gate::authorize('cetak', $sp);

        $pdf = Pdf::loadView('sp.surat', $this->renderer->data($sp) + ['modeCetak' => true])
            ->setPaper('a4')
            ->setOption(['isRemoteEnabled' => false]);

        $nama = 'Surat-Peringatan-'.preg_replace('/[^A-Za-z0-9]+/', '-', (string) $sp->santri?->nama).'-SP'.$sp->level.'.pdf';

        return $pdf->download($nama);
    }

    private function jalankan(callable $aksi, string $pesan)
    {
        try {
            $aksi();
        } catch (RuntimeException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', $pesan);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SantriRequest;
use App\Models\Jenjang;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PoinService;
use App\Services\SuratPeringatanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SantriController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private PoinService $poin,
        private SuratPeringatanService $surat,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Santri::class);

        $user = $request->user();

        $daftar = Santri::query()
            ->with(['jenjang', 'wali', 'pembimbing'])
            ->when($request->filled('jenjang_id'), fn ($q) => $q->where('jenjang_id', $request->integer('jenjang_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = '%'.$request->string('cari').'%';
                $q->where(fn ($sub) => $sub->where('nama', 'like', $cari)->orWhere('nis', 'like', $cari));
            })
            // Ustaz hanya melihat santri bimbingannya.
            ->when($user->isUstaz(), fn ($q) => $q->where(fn ($sub) => $sub->where('pembimbing_id', $user->id)->orWhereNull('pembimbing_id')))
            // Wali hanya melihat anaknya.
            ->when($user->isWali(), fn ($q) => $q->where('wali_user_id', $user->id))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('santri.index', [
            'daftar' => $daftar,
            'jenjang' => Jenjang::orderBy('urutan')->get(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Santri::class);

        return view('santri.form', [
            'santri' => new Santri(['status' => 'aktif', 'tahun_masuk' => now()->year]),
            'jenjang' => Jenjang::orderBy('urutan')->get(),
            'waliUser' => User::where('role', User::ROLE_WALI)->orderBy('name')->get(),
            'ustaz' => User::whereIn('role', [User::ROLE_USTAZ, User::ROLE_PENGASUH])->orderBy('name')->get(),
        ]);
    }

    public function store(SantriRequest $request)
    {
        $santri = Santri::create($request->validated());
        $this->audit->catat('tambah_santri', $santri, null, $santri->getAttributes());

        return redirect()->route('santri.show', $santri)->with('sukses', 'Data santri berhasil ditambahkan.');
    }

    public function show(Santri $santri, Request $request)
    {
        Gate::authorize('view', $santri);

        $tahunAjaran = $request->filled('tahun_ajaran_id')
            ? TahunAjaran::find($request->integer('tahun_ajaran_id'))
            : TahunAjaran::aktif();

        $santri->load(['jenjang', 'wali', 'pembimbing']);

        return view('santri.show', [
            'santri' => $santri,
            'tahunAjaran' => $tahunAjaran,
            'daftarTahun' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
            'pelanggaran' => $santri->pelanggaran()
                ->with(['kategori', 'tahunAjaran', 'pencatat'])
                ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
                ->orderByDesc('tanggal')
                ->get(),
            'surat' => $santri->suratPeringatan()->with('tahunAjaran')->orderByDesc('id')->get(),
            'arsip' => $santri->arsipTahunan()->with('tahunAjaran')->orderByDesc('id')->get(),
            'sanksi' => $santri->sanksi()->orderByDesc('tanggal_mulai')->get(),
            'rekap' => $this->poin->rekapTingkat($santri, $tahunAjaran),
            'rekomendasi' => $this->surat->rekomendasi($santri, $tahunAjaran),
        ]);
    }

    public function edit(Santri $santri)
    {
        Gate::authorize('update', $santri);

        return view('santri.form', [
            'santri' => $santri,
            'jenjang' => Jenjang::orderBy('urutan')->get(),
            'waliUser' => User::where('role', User::ROLE_WALI)->orderBy('name')->get(),
            'ustaz' => User::whereIn('role', [User::ROLE_USTAZ, User::ROLE_PENGASUH])->orderBy('name')->get(),
        ]);
    }

    public function update(SantriRequest $request, Santri $santri)
    {
        $lama = $santri->getAttributes();
        $santri->update($request->validated());

        $this->audit->catat('ubah_santri', $santri, $lama, $santri->fresh()->getAttributes());

        return redirect()->route('santri.show', $santri)->with('sukses', 'Data santri diperbarui.');
    }

    public function destroy(Santri $santri)
    {
        Gate::authorize('delete', $santri);

        $lama = $santri->getAttributes();
        $santri->delete();
        $this->audit->catat('hapus_santri', null, $lama, null);

        return redirect()->route('santri.index')->with('sukses', 'Data santri dihapus.');
    }
}

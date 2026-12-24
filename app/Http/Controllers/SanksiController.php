<?php

namespace App\Http\Controllers;

use App\Http\Requests\SanksiRequest;
use App\Models\Santri;
use App\Models\Sanksi;
use App\Models\SuratPeringatan;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SanksiController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Sanksi::class);

        $daftar = Sanksi::query()
            ->with(['santri.jenjang', 'pembina', 'suratPeringatan'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('cari'), fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('nama', 'like', '%'.$request->string('cari').'%')))
            ->orderByDesc('tanggal_mulai')
            ->paginate(15)
            ->withQueryString();

        return view('sanksi.index', [
            'daftar' => $daftar,
            'santri' => Santri::aktif()->orderBy('nama')->get(),
            'sp' => SuratPeringatan::where('status', 'terbit')->with('santri')->orderByDesc('id')->limit(100)->get(),
        ]);
    }

    public function store(SanksiRequest $request)
    {
        Gate::authorize('create', Sanksi::class);

        $data = $request->validated();
        $data['pembina_id'] = $request->user()->id;

        $sanksi = Sanksi::create($data);
        $this->audit->catat('tambah_sanksi', $sanksi, null, $sanksi->getAttributes());

        return back()->with('sukses', 'Data pembinaan/sanksi disimpan.');
    }

    public function update(SanksiRequest $request, Sanksi $sanksi)
    {
        Gate::authorize('update', $sanksi);

        $lama = $sanksi->getAttributes();
        $sanksi->update($request->validated());
        $this->audit->catat('ubah_sanksi', $sanksi, $lama, $sanksi->fresh()->getAttributes());

        return back()->with('sukses', 'Data pembinaan diperbarui.');
    }

    public function selesaikan(Sanksi $sanksi)
    {
        Gate::authorize('update', $sanksi);

        $sanksi->status = 'selesai';
        $sanksi->save();
        $this->audit->catat('selesaikan_sanksi', $sanksi);

        return back()->with('sukses', 'Sanksi ditandai selesai.');
    }

    public function destroy(Sanksi $sanksi)
    {
        Gate::authorize('delete', $sanksi);

        $lama = $sanksi->getAttributes();
        $sanksi->delete();
        $this->audit->catat('hapus_sanksi', null, $lama, null);

        return back()->with('sukses', 'Data sanksi dihapus.');
    }
}

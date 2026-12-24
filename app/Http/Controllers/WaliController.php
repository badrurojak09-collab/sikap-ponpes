<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class WaliController extends Controller
{
    public function index(Request $request)
    {
        $anak = Santri::query()
            ->with('jenjang')
            ->where('wali_user_id', $request->user()->id)
            ->orderBy('nama')
            ->get();

        return view('wali.index', [
            'anak' => $anak,
            'tahunAjaran' => TahunAjaran::aktif(),
        ]);
    }

    public function show(Request $request, Santri $santri)
    {
        abort_unless((int) $santri->wali_user_id === (int) $request->user()->id, 403);

        $santri->load('jenjang');
        $tahunAjaran = TahunAjaran::aktif();

        return view('wali.santri', [
            'santri' => $santri,
            'tahunAjaran' => $tahunAjaran,
            'pelanggaran' => $santri->pelanggaran()
                ->with('kategori')
                ->where('status', '!=', 'dibatalkan')
                ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id))
                ->orderByDesc('tanggal')
                ->get(),
            'surat' => $santri->suratPeringatan()->where('status', 'terbit')->orderByDesc('id')->get(),
        ]);
    }
}

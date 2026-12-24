@extends('layouts.app')

@section('judul', $santri->nama)
@section('subjudul', ($santri->jenjang?->nama ?? '-').' • NIS '.$santri->nis)

@section('isi')
<div class="grid grid-cols-3 gap-3 mb-4">
    <div class="kpi"><span class="kpi-label">Poin tahun ini</span><span class="kpi-nilai">{{ $santri->poin_tahun_ini }}</span></div>
    <div class="kpi kpi-emas"><span class="kpi-label">Akumulasi</span><span class="kpi-nilai">{{ $santri->poin_akumulasi }}</span></div>
    <div class="kpi kpi-biru"><span class="kpi-label">SP aktif</span><span class="kpi-nilai">{{ $santri->sp_level_aktif ?: '—' }}</span></div>
</div>

<div class="grid lg:grid-cols-2 gap-4">
    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Pelanggaran tahun ini</span></div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Tingkat</th><th>Poin</th></tr></thead>
                    <tbody>
                    @forelse ($pelanggaran as $p)
                        <tr>
                            <td data-label="Tanggal">{{ $p->tanggal?->format('d/m/Y') }}</td>
                            <td data-label="Kategori">{{ $p->kategori?->nama }}</td>
                            <td data-label="Tingkat"><span class="lencana lencana-{{ $p->tingkat }}">{{ $p->labelTingkat() }}</span></td>
                            <td data-label="Poin">{{ $p->poin }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-6 teks-redup">Tidak ada pelanggaran. Alhamdulillah.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Surat peringatan terbit</span></div>
        <div class="kartu-isi space-y-3">
            @forelse ($surat as $sp)
                <div class="border border-[#f1ead9] rounded-lg p-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <strong>SP {{ $sp->level }} — {{ $sp->nomor_surat }}</strong>
                        <span class="lencana lencana-ringan">Terbit</span>
                    </div>
                    <div class="text-xs teks-redup mt-1">{{ $sp->tanggal_terbit?->format('d F Y') }}</div>
                    @can('cetak', $sp)
                        <div class="flex gap-2 mt-2">
                            <a href="{{ route('sp.cetak', $sp) }}" target="_blank" rel="noopener" class="btn btn-garis btn-kecil">Lihat surat</a>
                            <a href="{{ route('sp.pdf', $sp) }}" class="btn btn-emas btn-kecil">Unduh PDF</a>
                        </div>
                    @endcan
                </div>
            @empty
                <p class="text-sm teks-redup">Belum ada surat peringatan.</p>
            @endforelse
        </div>
    </div>
</div>

<a href="{{ route('wali.dashboard') }}" class="btn btn-garis mt-4">Kembali</a>
@endsection

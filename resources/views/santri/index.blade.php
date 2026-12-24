@extends('layouts.app')

@section('judul', 'Data Santri')
@section('subjudul', auth()->user()->isUstaz()
    ? 'Santri bimbingan Anda'
    : 'Poin tahun berjalan dan akumulasi selama mondok')

@section('isi')
@if (auth()->user()->isAdmin())
    <div class="flex flex-wrap gap-2 mb-4">
        <a href="{{ route('santri.create') }}" class="btn btn-utama">+ Tambah santri</a>
        <a href="{{ route('ekspor.santri', ['format' => 'xlsx']) }}" class="btn btn-garis">Unduh XLSX</a>
        <a href="{{ route('ekspor.santri', ['format' => 'csv']) }}" class="btn btn-garis">Unduh CSV</a>
    </div>
@endif

<form method="GET" class="kartu kartu-isi mb-4 grid gap-3 sm:grid-cols-3">
    <div>
        <label class="form-label" for="cari">Cari</label>
        <input type="search" name="cari" id="cari" value="{{ request('cari') }}" class="form-input" placeholder="Nama atau NIS">
    </div>
    <div>
        <label class="form-label" for="jenjang_id">Jenjang</label>
        <select name="jenjang_id" id="jenjang_id" class="form-select">
            <option value="">Semua jenjang</option>
            @foreach ($jenjang as $j)
                <option value="{{ $j->id }}" @selected((int) request('jenjang_id') === $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2">
        <div class="flex-1">
            <label class="form-label" for="status">Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">Semua</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="lulus" @selected(request('status') === 'lulus')>Lulus</option>
                <option value="keluar" @selected(request('status') === 'keluar')>Keluar</option>
            </select>
        </div>
        <button class="btn btn-utama" type="submit">Filter</button>
    </div>
</form>

<div class="kartu">
    <div class="kartu-kepala">
        <span class="kartu-judul">Daftar santri</span>
        <span class="text-xs teks-redup">{{ $daftar->total() }} data</span>
    </div>
    <div class="kartu-isi p-0">
        <div class="tabel-gulir">
            <table class="tabel tabel-kartu">
                <thead>
                    <tr>
                        <th>NIS</th><th>Nama</th><th>Jenjang</th><th>Poin tahun ini</th><th>Akumulasi</th><th>SP</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($daftar as $s)
                    <tr>
                        <td data-label="NIS" class="font-mono text-xs">{{ $s->nis }}</td>
                        <td data-label="Nama">
                            <a href="{{ route('santri.show', $s) }}" class="font-semibold text-[#065f46] hover:underline">{{ $s->nama }}</a>
                            <div class="text-[11px] teks-redup">{{ $s->labelStatus() }}{{ $s->kamar ? ' • Kamar '.$s->kamar : '' }}</div>
                        </td>
                        <td data-label="Jenjang">{{ $s->jenjang?->nama }}</td>
                        <td data-label="Poin tahun ini"><strong>{{ $s->poin_tahun_ini }}</strong></td>
                        <td data-label="Akumulasi">{{ $s->poin_akumulasi }}</td>
                        <td data-label="SP">
                            @if ($s->sp_level_aktif > 0)
                                <span class="lencana lencana-emas">SP {{ $s->sp_level_aktif }}</span>
                            @else
                                <span class="lencana lencana-netral">—</span>
                            @endif
                        </td>
                        <td data-label="Aksi" class="tanpa-label">
                            <a href="{{ route('santri.show', $s) }}" class="btn btn-garis btn-kecil">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-8 teks-redup">Tidak ada santri pada filter ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($daftar->hasPages())
        <div class="px-4 py-3 border-t border-[#f1ead9]">{{ $daftar->links() }}</div>
    @endif
</div>
@endsection

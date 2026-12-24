@extends('layouts.app')

@section('judul', 'Sanksi & Pembinaan')
@section('subjudul', 'Catat status pembinaan santri dan kaitkan dengan SP')

@section('isi')
<div class="grid lg:grid-cols-3 gap-4">
    @can('create', App\Models\Sanksi::class)
        <div class="kartu h-fit">
            <div class="kartu-kepala"><span class="kartu-judul">Tambah pembinaan</span></div>
            <form method="POST" action="{{ route('sanksi.store') }}" class="kartu-isi space-y-3">
                @csrf
                <div>
                    <label class="form-label" for="santri_id">Santri</label>
                    <select name="santri_id" id="santri_id" class="form-select" required>
                        <option value="">— Pilih santri —</option>
                        @foreach ($santri as $s)
                            <option value="{{ $s->id }}" @selected((int) old('santri_id') === $s->id)>{{ $s->nama }} — {{ $s->nis }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="surat_peringatan_id">Kaitkan SP (opsional)</label>
                    <select name="surat_peringatan_id" id="surat_peringatan_id" class="form-select">
                        <option value="">— Tanpa SP —</option>
                        @foreach ($sp as $item)
                            <option value="{{ $item->id }}" @selected((int) old('surat_peringatan_id') === $item->id)>
                                SP {{ $item->level }} — {{ $item->santri?->nama }} ({{ $item->nomor_surat }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="jenis">Jenis pembinaan</label>
                    <input type="text" name="jenis" id="jenis" class="form-input" value="{{ old('jenis') }}" placeholder="Takzir / kerja bakti / bimbingan wali kelas" required>
                </div>
                <div>
                    <label class="form-label" for="deskripsi">Deskripsi</label>
                    <textarea name="deskripsi" id="deskripsi" rows="2" class="form-textarea">{{ old('deskripsi') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label" for="tanggal_mulai">Mulai</label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-input" value="{{ old('tanggal_mulai', now()->toDateString()) }}" required>
                    </div>
                    <div>
                        <label class="form-label" for="tanggal_selesai">Selesai</label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-input" value="{{ old('tanggal_selesai') }}">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="berjalan">Berjalan</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
                <button class="btn btn-utama w-full" type="submit">Simpan</button>
            </form>
        </div>
    @endcan

    <div class="kartu lg:col-span-2">
        <form method="GET" class="kartu-kepala gap-2">
            <span class="kartu-judul">Daftar pembinaan</span>
            <div class="flex gap-2">
                <input type="search" name="cari" value="{{ request('cari') }}" class="form-input" placeholder="Cari nama santri" style="max-width:12rem">
                <select name="status" class="form-select" style="max-width:9rem">
                    <option value="">Semua</option>
                    <option value="berjalan" @selected(request('status') === 'berjalan')>Berjalan</option>
                    <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                </select>
                <button class="btn btn-utama btn-kecil" type="submit">Filter</button>
            </div>
        </form>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Santri</th><th>Jenis</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($daftar as $item)
                        <tr>
                            <td data-label="Santri">
                                <a href="{{ route('santri.show', $item->santri_id) }}" class="font-semibold text-[#065f46] hover:underline">{{ $item->santri?->nama }}</a>
                                <div class="text-[11px] teks-redup">{{ $item->santri?->jenjang?->nama }}</div>
                            </td>
                            <td data-label="Jenis">
                                {{ $item->jenis }}
                                @if ($item->deskripsi) <div class="text-[11px] teks-redup">{{ $item->deskripsi }}</div> @endif
                            </td>
                            <td data-label="Periode" class="text-xs">
                                {{ $item->tanggal_mulai?->format('d/m/Y') }} — {{ $item->tanggal_selesai?->format('d/m/Y') ?? 'sekarang' }}
                            </td>
                            <td data-label="Status">
                                <span class="lencana {{ $item->status === 'berjalan' ? 'lencana-info' : 'lencana-ringan' }}">{{ $item->labelStatus() }}</span>
                            </td>
                            <td data-label="Aksi" class="tanpa-label">
                                @can('update', $item)
                                    @if ($item->status === 'berjalan')
                                        <form method="POST" action="{{ route('sanksi.selesai', $item) }}">
                                            @csrf
                                            <button class="btn btn-garis btn-kecil" type="submit">Selesaikan</button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-6 teks-redup">Belum ada data pembinaan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($daftar->hasPages())
            <div class="px-4 py-3 border-t border-[#f1ead9]">{{ $daftar->links() }}</div>
        @endif
    </div>
</div>
@endsection

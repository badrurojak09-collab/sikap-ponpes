@extends('layouts.app')

@section('judul', 'Kategori & Bobot Poin')
@section('subjudul', 'Bobot poin diambil saat pelanggaran dicatat, perubahan tidak mengubah data lama')

@section('isi')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="kartu h-fit">
        <div class="kartu-kepala"><span class="kartu-judul">Tambah kategori</span></div>
        <form method="POST" action="{{ route('master.kategori.simpan') }}" class="kartu-isi space-y-3">
            @csrf
            <div>
                <label class="form-label" for="nama">Nama pelanggaran</label>
                <input type="text" name="nama" id="nama" class="form-input" value="{{ old('nama') }}" placeholder="Terlambat shalat berjamaah" required>
            </div>
            <div>
                <label class="form-label" for="tingkat">Tingkat</label>
                <select name="tingkat" id="tingkat" class="form-select">
                    @foreach (\App\Models\KategoriPelanggaran::TINGKAT as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('tingkat') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="poin">Bobot poin</label>
                <input type="number" name="poin" id="poin" min="1" max="500" class="form-input" value="{{ old('poin', 5) }}" required>
            </div>
            <div>
                <label class="form-label" for="deskripsi">Deskripsi</label>
                <textarea name="deskripsi" id="deskripsi" rows="2" class="form-textarea">{{ old('deskripsi') }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" checked> Aktif</label>
            <button class="btn btn-utama w-full" type="submit">Simpan kategori</button>
        </form>
    </div>

    <div class="kartu lg:col-span-2">
        <div class="kartu-kepala">
            <span class="kartu-judul">Daftar kategori</span>
            <span class="text-xs teks-redup">{{ $daftar->count() }} data</span>
        </div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Nama</th><th>Tingkat</th><th>Poin</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($daftar as $k)
                        <tr>
                            <td data-label="Nama">
                                {{ $k->nama }}
                                <details class="mt-1">
                                    <summary class="text-[11px] text-[#065f46] cursor-pointer">Ubah</summary>
                                    <form method="POST" action="{{ route('master.kategori.ubah', $k) }}" class="mt-2 grid gap-2">
                                        @csrf @method('PUT')
                                        <input type="text" name="nama" value="{{ $k->nama }}" class="form-input" required>
                                        <select name="tingkat" class="form-select">
                                            @foreach (\App\Models\KategoriPelanggaran::TINGKAT as $nilai => $label)
                                                <option value="{{ $nilai }}" @selected($k->tingkat === $nilai)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="poin" value="{{ $k->poin }}" min="1" max="500" class="form-input" required>
                                        <textarea name="deskripsi" rows="2" class="form-textarea">{{ $k->deskripsi }}</textarea>
                                        <label class="text-xs flex items-center gap-2"><input type="checkbox" name="aktif" value="1" @checked($k->aktif)> Aktif</label>
                                        <button class="btn btn-emas btn-kecil" type="submit">Simpan</button>
                                    </form>
                                </details>
                            </td>
                            <td data-label="Tingkat"><span class="lencana lencana-{{ $k->tingkat }}">{{ $k->labelTingkat() }}</span></td>
                            <td data-label="Poin"><strong>{{ $k->poin }}</strong></td>
                            <td data-label="Status">
                                <span class="lencana {{ $k->aktif ? 'lencana-ringan' : 'lencana-netral' }}">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td data-label="Aksi" class="tanpa-label">
                                <form method="POST" action="{{ route('master.kategori.hapus', $k) }}" data-konfirmasi="Hapus kategori {{ $k->nama }}?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-bahaya btn-kecil" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

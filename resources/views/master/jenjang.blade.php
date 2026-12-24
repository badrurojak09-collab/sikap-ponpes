@extends('layouts.app')

@section('judul', 'Klaster Jenjang')
@section('subjudul', 'SMP, SMA/MA/SMK, dan Perguruan Tinggi')

@section('isi')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Tambah jenjang</span></div>
        <form method="POST" action="{{ route('master.jenjang.simpan') }}" class="kartu-isi space-y-3">
            @csrf
            <div>
                <label class="form-label" for="nama">Nama jenjang</label>
                <input type="text" name="nama" id="nama" class="form-input" value="{{ old('nama') }}" placeholder="SMA/MA/SMK" required>
            </div>
            <div>
                <label class="form-label" for="kode">Kode</label>
                <input type="text" name="kode" id="kode" class="form-input" value="{{ old('kode') }}" placeholder="SMA" required>
            </div>
            <div>
                <label class="form-label" for="urutan">Urutan tampil</label>
                <input type="number" name="urutan" id="urutan" class="form-input" value="{{ old('urutan', 1) }}" min="1" max="99" required>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" checked> Aktif</label>
            <button class="btn btn-utama w-full" type="submit">Simpan</button>
        </form>
    </div>

    <div class="kartu lg:col-span-2">
        <div class="kartu-kepala">
            <span class="kartu-judul">Daftar jenjang</span>
            <span class="text-xs teks-redup">{{ $daftar->count() }} data</span>
        </div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Nama</th><th>Kode</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($daftar as $j)
                        <tr>
                            <td data-label="Nama">
                                {{ $j->nama }}
                                <details class="mt-1">
                                    <summary class="text-[11px] text-[#065f46] cursor-pointer">Ubah data</summary>
                                    <form method="POST" action="{{ route('master.jenjang.ubah', $j) }}" class="mt-2 grid gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="nama" value="{{ $j->nama }}" class="form-input" required>
                                        <input type="text" name="kode" value="{{ $j->kode }}" class="form-input" required>
                                        <input type="number" name="urutan" value="{{ $j->urutan }}" class="form-input" min="1" max="99" required>
                                        <label class="text-xs flex items-center gap-2"><input type="checkbox" name="aktif" value="1" @checked($j->aktif)> Aktif</label>
                                        <button class="btn btn-emas btn-kecil" type="submit">Simpan</button>
                                    </form>
                                </details>
                            </td>
                            <td data-label="Kode" class="font-mono text-xs">{{ $j->kode }}</td>
                            <td data-label="Urutan">{{ $j->urutan }}</td>
                            <td data-label="Status">
                                <span class="lencana {{ $j->aktif ? 'lencana-ringan' : 'lencana-netral' }}">{{ $j->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td data-label="Aksi" class="tanpa-label">
                                <form method="POST" action="{{ route('master.jenjang.hapus', $j) }}" data-konfirmasi="Hapus jenjang {{ $j->nama }}?">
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

@extends('layouts.app')

@section('judul', 'Akun Pengguna')
@section('subjudul', 'Kelola akun dan peran pengguna sistem')

@section('isi')
<div class="flex flex-wrap gap-2 mb-4">
    <a href="{{ route('pengguna.create') }}" class="btn btn-utama">+ Tambah akun</a>
</div>

<div class="kartu">
    <div class="kartu-kepala">
        <span class="kartu-judul">Daftar pengguna</span>
        <span class="text-xs teks-redup">{{ $daftar->total() }} akun</span>
    </div>
    <div class="kartu-isi p-0">
        <div class="tabel-gulir">
            <table class="tabel tabel-kartu">
                <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($daftar as $p)
                    <tr>
                        <td data-label="Nama" class="font-semibold">{{ $p->name }}</td>
                        <td data-label="Email" class="text-xs">{{ $p->email }}</td>
                        <td data-label="Peran"><span class="lencana lencana-info">{{ $p->labelRole() }}</span></td>
                        <td data-label="Status">
                            <span class="lencana {{ $p->aktif ? 'lencana-ringan' : 'lencana-berat' }}">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td data-label="Aksi" class="tanpa-label">
                            <div class="flex gap-1 justify-end">
                                <a href="{{ route('pengguna.edit', $p) }}" class="btn btn-garis btn-kecil">Ubah</a>
                                @if ($p->id !== auth()->id())
                                    <form method="POST" action="{{ route('pengguna.destroy', $p) }}" data-konfirmasi="Hapus akun {{ $p->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-bahaya btn-kecil" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @if ($daftar->hasPages())
        <div class="px-4 py-3 border-t border-[#f1ead9]">{{ $daftar->links() }}</div>
    @endif
</div>
@endsection

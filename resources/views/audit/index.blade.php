@extends('layouts.app')

@section('judul', 'Audit Log')
@section('subjudul', 'Jejak perubahan data penting. Catatan ini tidak bisa diubah atau dihapus.')

@section('isi')
<form method="GET" class="kartu kartu-isi mb-4 grid gap-3 sm:grid-cols-4">
    <div>
        <label class="form-label" for="aksi">Aksi</label>
        <select name="aksi" id="aksi" class="form-select">
            <option value="">Semua aksi</option>
            @foreach ($daftarAksi as $aksi)
                <option value="{{ $aksi }}" @selected(request('aksi') === $aksi)>{{ $aksi }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="user_id">Pengguna</label>
        <select name="user_id" id="user_id" class="form-select">
            <option value="">Semua pengguna</option>
            @foreach ($daftarUser as $u)
                <option value="{{ $u->id }}" @selected((int) request('user_id') === $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="cari">Cari aksi</label>
        <input type="search" name="cari" id="cari" value="{{ request('cari') }}" class="form-input" placeholder="misal: sp">
    </div>
    <div class="flex items-end"><button class="btn btn-utama w-full" type="submit">Filter</button></div>
</form>

<div class="kartu">
    <div class="kartu-kepala">
        <span class="kartu-judul">Riwayat aktivitas</span>
        <span class="text-xs teks-redup">{{ $daftar->total() }} catatan</span>
    </div>
    <div class="kartu-isi p-0">
        <div class="tabel-gulir">
            <table class="tabel tabel-kartu">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Perubahan</th><th>IP</th></tr></thead>
                <tbody>
                @forelse ($daftar as $log)
                    <tr>
                        <td data-label="Waktu" class="text-xs">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td data-label="Pengguna">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td data-label="Aksi"><span class="lencana lencana-info">{{ $log->aksi }}</span></td>
                        <td data-label="Objek" class="text-xs">
                            {{ $log->model_type ? class_basename($log->model_type) : '—' }}
                            @if ($log->model_id) #{{ $log->model_id }} @endif
                        </td>
                        <td data-label="Perubahan" class="text-xs">
                            <details>
                                <summary class="cursor-pointer text-[#065f46]">Lihat data</summary>
                                <pre class="mt-1 whitespace-pre-wrap text-[10px] bg-[#fcfbf7] border border-[#f1ead9] rounded p-2 max-w-xs">{{ json_encode($log->data_baru ?? $log->data_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                        </td>
                        <td data-label="IP" class="text-xs">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-6 teks-redup">Belum ada catatan audit.</td></tr>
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

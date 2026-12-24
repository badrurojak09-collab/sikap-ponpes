@extends('layouts.app')

@section('judul', 'Surat Peringatan')
@section('subjudul', 'Antrean verifikasi Keamanan dan approval Pengasuh')

@section('isi')
<div class="flex flex-wrap gap-2 mb-4">
    <a href="{{ route('ekspor.surat', ['format' => 'xlsx']) }}" class="btn btn-garis">Rekap XLSX</a>
    <a href="{{ route('ekspor.surat', ['format' => 'csv']) }}" class="btn btn-garis">Rekap CSV</a>
</div>

<form method="GET" class="kartu kartu-isi mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
    <div>
        <label class="form-label" for="cari">Cari</label>
        <input type="search" name="cari" id="cari" value="{{ request('cari') }}" class="form-input" placeholder="Nomor surat / nama / NIS">
    </div>
    <div>
        <label class="form-label" for="status">Status</label>
        <select name="status" id="status" class="form-select">
            <option value="">Semua status</option>
            @foreach ($statusOpsi as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="level">Level</label>
        <select name="level" id="level" class="form-select">
            <option value="">Semua level</option>
            @foreach ([1, 2, 3] as $l)
                <option value="{{ $l }}" @selected((int) request('level') === $l)>SP {{ $l }}</option>
            @endforeach
        </select>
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
            <label class="form-label" for="tahun_ajaran_id">Tahun ajaran</label>
            <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select">
                <option value="">Semua</option>
                @foreach ($daftarTahun as $t)
                    <option value="{{ $t->id }}" @selected((int) request('tahun_ajaran_id') === $t->id)>{{ $t->nama }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-utama" type="submit">Filter</button>
    </div>
</form>

<div class="kartu">
    <div class="kartu-kepala">
        <span class="kartu-judul">Daftar surat peringatan</span>
        <span class="text-xs teks-redup">{{ $daftar->total() }} data</span>
    </div>
    <div class="kartu-isi p-0">
        <div class="tabel-gulir">
            <table class="tabel tabel-kartu">
                <thead>
                    <tr><th>Nomor / dibuat</th><th>Santri</th><th>Level</th><th>Poin</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                @forelse ($daftar as $sp)
                    <tr>
                        <td data-label="Nomor / dibuat">
                            <div class="font-mono text-xs">{{ $sp->nomor_surat ?? 'Draft' }}</div>
                            <div class="text-[11px] teks-redup">{{ $sp->created_at?->format('d/m/Y') }}</div>
                        </td>
                        <td data-label="Santri">
                            <a href="{{ route('santri.show', $sp->santri_id) }}" class="font-semibold text-[#065f46] hover:underline">{{ $sp->santri?->nama }}</a>
                            <div class="text-[11px] teks-redup">{{ $sp->santri?->jenjang?->nama }} • {{ $sp->tahunAjaran?->nama }}</div>
                        </td>
                        <td data-label="Level"><span class="lencana lencana-emas">SP {{ $sp->level }}</span></td>
                        <td data-label="Poin">
                            <div class="text-xs">Tahun ini: <strong>{{ $sp->poin_tahun_ini }}</strong></div>
                            <div class="text-xs teks-redup">Akumulasi: {{ $sp->poin_akumulasi }}</div>
                        </td>
                        <td data-label="Status"><span class="lencana {{ $sp->kelasStatus() }}">{{ $sp->labelStatus() }}</span></td>
                        <td data-label="Aksi" class="tanpa-label">
                            <a href="{{ route('sp.show', $sp) }}" class="btn btn-garis btn-kecil">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-8 teks-redup">Tidak ada surat peringatan pada filter ini.</td></tr>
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

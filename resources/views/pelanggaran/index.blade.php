@extends('layouts.app')

@section('judul', 'Pelanggaran')
@section('subjudul', 'Catatan pelanggaran santri dan poin yang dihasilkan')

@section('isi')
<div class="flex flex-wrap items-center gap-2 mb-4">
    @can('create', App\Models\Pelanggaran::class)
        <a href="{{ route('pelanggaran.create') }}" class="btn btn-utama">+ Catat pelanggaran</a>
    @endcan
    <div class="ml-auto flex flex-wrap gap-2">
        <a href="{{ route('ekspor.pelanggaran', ['format' => 'xlsx']) }}" class="btn btn-garis">Unduh XLSX</a>
        <a href="{{ route('ekspor.pelanggaran', ['format' => 'csv']) }}" class="btn btn-garis">Unduh CSV</a>
    </div>
</div>

<livewire:tabel-pelanggaran />
@endsection

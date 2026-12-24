@extends('layouts.app')

@section('judul', 'Template Surat SP')
@section('subjudul', 'Kop, isi surat, dan penandatangan. Gunakan variabel dinamis di bawah.')

@php
    $kopBawaan = "PONDOK PESANTREN AL-HIKMAH\nJl. Raya Pesantren No. 1, Jawa Timur";
    $isiBawaan = "Yang bertanda tangan di bawah ini menetapkan Surat Peringatan {{level_sp}} kepada:\n\n"
        ."Nama santri: {{nama_santri}}\nNIS: {{nis}}\nJenjang: {{jenjang}}\nKamar: {{kamar}}\n\n"
        ."Poin tahun ajaran berjalan: {{poin_tahun_ini}}\nPoin akumulasi: {{poin_akumulasi}}\n\n"
        ."Pelanggaran pemicu:\n{{ringkasan_pelanggaran}}";
@endphp

@section('isi')
<div class="kartu mb-4">
    <div class="kartu-kepala"><span class="kartu-judul">Variabel tersedia</span></div>
    <div class="kartu-isi flex flex-wrap gap-2">
        @foreach ($variabel as $kode => $keterangan)
            <span class="lencana lencana-netral" title="{{ $keterangan }}"><code>{{ $kode }}</code></span>
        @endforeach
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="kartu h-fit">
        <div class="kartu-kepala"><span class="kartu-judul">Template baru</span></div>
        <form method="POST" action="{{ route('master.template.simpan') }}" class="kartu-isi space-y-3">
            @csrf
            <div>
                <label class="form-label" for="nama">Nama template</label>
                <input type="text" name="nama" id="nama" class="form-input" value="{{ old('nama', 'Template SP Utama') }}" required>
            </div>
            <div>
                <label class="form-label" for="kop">Kop pondok</label>
                <textarea name="kop" id="kop" rows="4" class="form-textarea" required>{{ old('kop', $kopBawaan) }}</textarea>
            </div>
            <div>
                <label class="form-label" for="isi">Isi surat</label>
                <textarea name="isi" id="isi" rows="10" class="form-textarea" required>{{ old('isi', $isiBawaan) }}</textarea>
            </div>
            <div>
                <label class="form-label" for="catatan_kaki">Catatan kaki</label>
                <textarea name="catatan_kaki" id="catatan_kaki" rows="2" class="form-textarea">{{ old('catatan_kaki', 'Surat ini merupakan dokumen resmi Pondok Pesantren.') }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="form-label" for="nama_keamanan">Nama Keamanan</label>
                    <input type="text" name="nama_keamanan" id="nama_keamanan" class="form-input" value="{{ old('nama_keamanan', 'Ust. Ahmad Fauzi') }}">
                </div>
                <div>
                    <label class="form-label" for="jabatan_keamanan">Jabatan</label>
                    <input type="text" name="jabatan_keamanan" id="jabatan_keamanan" class="form-input" value="{{ old('jabatan_keamanan', 'Kepala Keamanan') }}">
                </div>
                <div>
                    <label class="form-label" for="nama_pengasuh">Nama Pengasuh</label>
                    <input type="text" name="nama_pengasuh" id="nama_pengasuh" class="form-input" value="{{ old('nama_pengasuh', 'KH. Abdul Rahman') }}">
                </div>
                <div>
                    <label class="form-label" for="jabatan_pengasuh">Jabatan</label>
                    <input type="text" name="jabatan_pengasuh" id="jabatan_pengasuh" class="form-input" value="{{ old('jabatan_pengasuh', 'Pengasuh') }}">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" checked> Jadikan template aktif</label>
            <button class="btn btn-utama w-full" type="submit">Simpan template</button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-4">
        @foreach ($daftar as $t)
            <div class="kartu">
                <div class="kartu-kepala">
                    <div>
                        <span class="kartu-judul">{{ $t->nama }}</span>
                        <div class="text-xs teks-redup">Diperbarui {{ $t->updated_at?->format('d/m/Y H:i') }}</div>
                    </div>
                    <span class="lencana {{ $t->aktif ? 'lencana-ringan' : 'lencana-netral' }}">{{ $t->aktif ? 'Aktif' : 'Arsip' }}</span>
                </div>
                <div class="kartu-isi">
                    <details>
                        <summary class="text-sm text-[#065f46] cursor-pointer font-semibold">Ubah template</summary>
                        <form method="POST" action="{{ route('master.template.ubah', $t) }}" class="mt-3 space-y-3">
                            @csrf @method('PUT')
                            <input type="text" name="nama" value="{{ $t->nama }}" class="form-input" required>
                            <textarea name="kop" rows="3" class="form-textarea" required>{{ $t->kop }}</textarea>
                            <textarea name="isi" rows="12" class="form-textarea" required>{{ $t->isi }}</textarea>
                            <textarea name="catatan_kaki" rows="2" class="form-textarea">{{ $t->catatan_kaki }}</textarea>
                            <div class="grid sm:grid-cols-2 gap-2">
                                <input type="text" name="nama_keamanan" value="{{ $t->nama_keamanan }}" class="form-input" placeholder="Nama Keamanan">
                                <input type="text" name="jabatan_keamanan" value="{{ $t->jabatan_keamanan }}" class="form-input" placeholder="Jabatan Keamanan">
                                <input type="text" name="nama_pengasuh" value="{{ $t->nama_pengasuh }}" class="form-input" placeholder="Nama Pengasuh">
                                <input type="text" name="jabatan_pengasuh" value="{{ $t->jabatan_pengasuh }}" class="form-input" placeholder="Jabatan Pengasuh">
                            </div>
                            <label class="text-sm flex items-center gap-2"><input type="checkbox" name="aktif" value="1" @checked($t->aktif)> Template aktif</label>
                            <button class="btn btn-emas btn-kecil" type="submit">Simpan perubahan</button>
                        </form>
                    </details>
                    <pre class="mt-3 text-[11px] whitespace-pre-wrap teks-redup bg-[#fcfbf7] border border-[#f1ead9] rounded-lg p-3">{{ \Illuminate\Support\Str::limit($t->isi, 400) }}</pre>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

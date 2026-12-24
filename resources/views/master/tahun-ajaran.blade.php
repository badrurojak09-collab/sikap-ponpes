@extends('layouts.app')

@section('judul', 'Tahun Ajaran')
@section('subjudul', 'Tutup tahun ajaran untuk mengarsipkan poin dan mereset poin tahun berjalan')

@section('isi')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Tambah tahun ajaran</span></div>
        <form method="POST" action="{{ route('master.tahun-ajaran.simpan') }}" class="kartu-isi space-y-3">
            @csrf
            <div>
                <label class="form-label" for="nama">Nama</label>
                <input type="text" name="nama" id="nama" class="form-input" value="{{ old('nama') }}" placeholder="2027/2028" required>
            </div>
            <div>
                <label class="form-label" for="tanggal_mulai">Tanggal mulai</label>
                <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-input" value="{{ old('tanggal_mulai') }}" required>
            </div>
            <div>
                <label class="form-label" for="tanggal_selesai">Tanggal selesai</label>
                <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-input" value="{{ old('tanggal_selesai') }}" required>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1"> Jadikan tahun aktif</label>
            <button class="btn btn-utama w-full" type="submit">Simpan</button>
        </form>

        <div class="kartu-isi border-t border-[#f1ead9] text-xs teks-redup space-y-2">
            <p><strong>Reset tahunan:</strong> aksi tutup tahun akan mengarsipkan poin dan SP tiap santri, mereset poin tahun berjalan dan level SP aktif, serta mengaktifkan tahun ajaran berikutnya.</p>
            <p>Poin akumulasi mondok tetap tersimpan.</p>
        </div>
    </div>

    <div class="lg:col-span-2 space-y-4">
        @foreach ($daftar as $t)
            <div class="kartu">
                <div class="kartu-kepala">
                    <div>
                        <span class="kartu-judul">{{ $t->nama }}</span>
                        <div class="text-xs teks-redup">{{ $t->tanggal_mulai?->format('d/m/Y') }} — {{ $t->tanggal_selesai?->format('d/m/Y') }}</div>
                    </div>
                    <div class="flex flex-wrap gap-2 items-center">
                        @if ($t->aktif)
                            <span class="lencana lencana-ringan">Aktif</span>
                        @elseif ($t->sudahDitutup())
                            <span class="lencana lencana-netral">Ditutup {{ $t->ditutup_pada?->format('d/m/Y') }}</span>
                        @else
                            <span class="lencana lencana-info">Belum aktif</span>
                        @endif
                    </div>
                </div>
                <div class="kartu-isi space-y-3">
                    <div class="flex flex-wrap gap-2">
                        @unless ($t->aktif || $t->sudahDitutup())
                            <form method="POST" action="{{ route('master.tahun-ajaran.aktifkan', $t) }}">
                                @csrf
                                <button class="btn btn-garis btn-kecil" type="submit">Aktifkan</button>
                            </form>
                        @endunless

                        @unless ($t->sudahDitutup())
                            <form method="POST" action="{{ route('master.tahun-ajaran.tutup', $t) }}" class="flex flex-wrap items-end gap-2"
                                  data-konfirmasi="Tutup tahun ajaran {{ $t->nama }}? Poin tahun berjalan akan direset dan diarsipkan.">
                                @csrf
                                <label class="text-xs flex items-center gap-2">
                                    <input type="checkbox" name="konfirmasi" value="1" required> Saya paham data akan diarsipkan
                                </label>
                                <label class="text-xs flex items-center gap-2">
                                    <input type="checkbox" name="lewat_antrean" value="1"> Lewat antrean (job)
                                </label>
                                <button class="btn btn-emas btn-kecil" type="submit">Tutup tahun ajaran</button>
                            </form>
                        @endunless

                        <details class="w-full">
                            <summary class="text-[11px] text-[#065f46] cursor-pointer">Ubah data tahun ajaran</summary>
                            <form method="POST" action="{{ route('master.tahun-ajaran.ubah', $t) }}" class="mt-2 grid gap-2 sm:grid-cols-3">
                                @csrf @method('PUT')
                                <input type="text" name="nama" value="{{ $t->nama }}" class="form-input" required>
                                <input type="date" name="tanggal_mulai" value="{{ $t->tanggal_mulai?->toDateString() }}" class="form-input" required>
                                <input type="date" name="tanggal_selesai" value="{{ $t->tanggal_selesai?->toDateString() }}" class="form-input" required>
                                <label class="text-xs flex items-center gap-2"><input type="checkbox" name="aktif" value="1" @checked($t->aktif)> Aktif</label>
                                <button class="btn btn-emas btn-kecil" type="submit">Simpan</button>
                            </form>
                        </details>

                        <form method="POST" action="{{ route('master.tahun-ajaran.hapus', $t) }}" class="ml-auto"
                              data-konfirmasi="Hapus tahun ajaran {{ $t->nama }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-bahaya btn-kecil" type="submit">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

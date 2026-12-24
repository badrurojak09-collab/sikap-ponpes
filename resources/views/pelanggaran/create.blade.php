@extends('layouts.app')

@section('judul', 'Catat Pelanggaran')
@section('subjudul', 'Poin santri diperbarui otomatis setelah data disimpan')

@section('isi')
<div class="grid lg:grid-cols-3 gap-4">
    <form method="POST" action="{{ route('pelanggaran.store') }}" enctype="multipart/form-data" class="kartu lg:col-span-2">
        @csrf
        <div class="kartu-kepala"><span class="kartu-judul">Form pelanggaran</span></div>
        <div class="kartu-isi grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="form-label" for="santri_id">Santri</label>
                <select name="santri_id" id="santri_id" class="form-select @error('santri_id') salah @enderror" required>
                    <option value="">— Pilih santri —</option>
                    @foreach ($santri->groupBy(fn ($s) => $s->jenjang?->nama ?? 'Tanpa Jenjang') as $namaJenjang => $grup)
                        <optgroup label="{{ $namaJenjang }}">
                            @foreach ($grup as $s)
                                <option value="{{ $s->id }}" @selected((int) old('santri_id', $santriTerpilih) === $s->id)>
                                    {{ $s->nama }} — {{ $s->nis }} (poin {{ $s->poin_tahun_ini }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('santri_id') <p class="form-galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label" for="kategori_id">Kategori pelanggaran</label>
                <select name="kategori_id" id="kategori_id" class="form-select @error('kategori_id') salah @enderror" required>
                    <option value="">— Pilih kategori —</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected(old('kategori_id') == $k->id)>
                            {{ $k->nama }} ({{ $k->labelTingkat() }} • {{ $k->poin }} poin)
                        </option>
                    @endforeach
                </select>
                @error('kategori_id') <p class="form-galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label" for="tahun_ajaran_id">Tahun ajaran</label>
                <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') salah @enderror" required>
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t->id }}" @selected((int) old('tahun_ajaran_id', $tahunAktif?->id) === $t->id)>
                            {{ $t->nama }}{{ $t->aktif ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('tahun_ajaran_id') <p class="form-galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label" for="tanggal">Tanggal kejadian</label>
                <input type="date" name="tanggal" id="tanggal" class="form-input @error('tanggal') salah @enderror"
                       value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                @error('tanggal') <p class="form-galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label" for="bukti">Bukti foto (opsional)</label>
                <input type="file" name="bukti" id="bukti" accept="image/*" class="form-input @error('bukti') salah @enderror">
                <p class="form-bantuan">JPG/PNG/WEBP, maksimal 2 MB.</p>
                @error('bukti') <p class="form-galat">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="form-label" for="catatan">Catatan / kronologi</label>
                <textarea name="catatan" id="catatan" rows="4" class="form-textarea @error('catatan') salah @enderror"
                          placeholder="Kronologi singkat, tempat, dan saksi bila ada.">{{ old('catatan') }}</textarea>
                @error('catatan') <p class="form-galat">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="kartu-kepala border-t border-b-0 border-l-0 border-r-0">
            <a href="{{ route('pelanggaran.index') }}" class="btn btn-garis">Batal</a>
            <button type="submit" class="btn btn-utama ml-auto">Simpan pelanggaran</button>
        </div>
    </form>

    <div class="kartu h-fit">
        <div class="kartu-kepala"><span class="kartu-judul">Cara kerja poin</span></div>
        <div class="kartu-isi text-sm space-y-2 teks-redup">
            <p>Poin diambil dari bobot kategori saat pelanggaran dicatat (snapshot).</p>
            <p>Bila poin tahun berjalan melewati ambang, sistem otomatis membuat rekomendasi SP.</p>
            <p>Ambang SP saat ini:</p>
            <ul class="list-disc pl-5">
                <li>SP 1: {{ \App\Models\Pengaturan::angka('sp1_poin', 30) }} poin</li>
                <li>SP 2: {{ \App\Models\Pengaturan::angka('sp2_poin', 60) }} poin</li>
                <li>SP 3: {{ \App\Models\Pengaturan::angka('sp3_poin', 100) }} poin</li>
            </ul>
            <p>SP harus diverifikasi Keamanan lalu disetujui Pengasuh sebelum resmi terbit.</p>
        </div>
    </div>
</div>
@endsection

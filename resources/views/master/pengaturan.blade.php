@extends('layouts.app')

@section('judul', 'Pengaturan Sistem')
@section('subjudul', 'Ambang SP, identitas pondok, dan fitur wali santri')

@section('isi')
<form method="POST" action="{{ route('master.pengaturan.simpan') }}" class="grid lg:grid-cols-2 gap-4">
    @csrf
    @method('PUT')

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Identitas pondok</span></div>
        <div class="kartu-isi space-y-3">
            <div>
                <label class="form-label" for="nama_pondok">Nama pondok</label>
                <input type="text" name="nama_pondok" id="nama_pondok" class="form-input"
                       value="{{ old('nama_pondok', $nilai['nama_pondok'] ?? 'Pondok Pesantren Al-Hikmah') }}" required>
            </div>
            <div>
                <label class="form-label" for="alamat_pondok">Alamat</label>
                <input type="text" name="alamat_pondok" id="alamat_pondok" class="form-input"
                       value="{{ old('alamat_pondok', $nilai['alamat_pondok'] ?? '') }}">
            </div>
            <div>
                <label class="form-label" for="format_nomor_surat">Format nomor surat</label>
                <input type="text" name="format_nomor_surat" id="format_nomor_surat" class="form-input"
                       value="{{ old('format_nomor_surat', $nilai['format_nomor_surat'] ?? 'SP-{level}/{urut}/PP-{pondok}/{tahun_ajaran}') }}" required>
                <p class="form-bantuan">Token: {level}, {urut} (berurutan per tahun ajaran), {tahun}, {tahun_ajaran}, {pondok} (kode dari nama pondok di atas, contoh ALHIKMAH).</p>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Ambang batas SP</span></div>
        <div class="kartu-isi space-y-3">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="form-label" for="sp1_poin">SP 1</label>
                    <input type="number" name="sp1_poin" id="sp1_poin" min="1" max="1000" class="form-input"
                           value="{{ old('sp1_poin', $nilai['sp1_poin'] ?? 30) }}" required>
                </div>
                <div>
                    <label class="form-label" for="sp2_poin">SP 2</label>
                    <input type="number" name="sp2_poin" id="sp2_poin" min="2" max="1000" class="form-input"
                           value="{{ old('sp2_poin', $nilai['sp2_poin'] ?? 60) }}" required>
                </div>
                <div>
                    <label class="form-label" for="sp3_poin">SP 3</label>
                    <input type="number" name="sp3_poin" id="sp3_poin" min="3" max="1000" class="form-input"
                           value="{{ old('sp3_poin', $nilai['sp3_poin'] ?? 100) }}" required>
                </div>
            </div>
            <p class="form-bantuan">Nilai harus naik berurutan. Poin dihitung dari tahun ajaran berjalan.</p>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Fitur wali santri (opsional)</span></div>
        <div class="kartu-isi space-y-3">
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="wali_fitur_aktif" value="1" class="mt-1"
                       @checked(old('wali_fitur_aktif', \App\Models\Pengaturan::nyala('wali_fitur_aktif', true)))>
                <span>
                    <strong>Aktifkan fitur wali santri</strong><br>
                    Bila mati, menu dan halaman wali tidak bisa diakses (403).
                </span>
            </label>
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="wali_wajib" value="1" class="mt-1"
                       @checked(old('wali_wajib', \App\Models\Pengaturan::nyala('wali_wajib', true)))>
                <span>
                    <strong>Wajibkan data wali saat input santri</strong><br>
                    Bila mati, data wali tetap opsional.
                </span>
            </label>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Simpan</span></div>
        <div class="kartu-isi">
            <p class="text-sm teks-redup mb-3">Perubahan ambang SP berlaku untuk perhitungan berikutnya. SP yang sudah terbit tidak berubah.</p>
            <button class="btn btn-utama w-full" type="submit">Simpan pengaturan</button>
        </div>
    </div>
</form>
@endsection

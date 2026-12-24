@extends('layouts.app')

@php
    $edit = $santri->exists;
    $waliWajib = \App\Models\Pengaturan::nyala('wali_wajib', false);
@endphp

@section('judul', $edit ? 'Ubah Data Santri' : 'Tambah Santri')
@section('subjudul', 'Data wali bersifat opsional sesuai pengaturan sistem')

@section('isi')
<form method="POST" action="{{ $edit ? route('santri.update', $santri) : route('santri.store') }}" class="kartu">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="kartu-kepala"><span class="kartu-judul">Identitas santri</span></div>
    <div class="kartu-isi grid gap-4 sm:grid-cols-2">
        <div>
            <label class="form-label" for="nis">NIS</label>
            <input type="text" name="nis" id="nis" value="{{ old('nis', $santri->nis) }}" class="form-input @error('nis') salah @enderror" required>
            @error('nis') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="nama">Nama lengkap</label>
            <input type="text" name="nama" id="nama" value="{{ old('nama', $santri->nama) }}" class="form-input @error('nama') salah @enderror" required>
            @error('nama') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="jenjang_id">Klaster jenjang</label>
            <select name="jenjang_id" id="jenjang_id" class="form-select @error('jenjang_id') salah @enderror" required>
                @foreach ($jenjang as $j)
                    <option value="{{ $j->id }}" @selected((int) old('jenjang_id', $santri->jenjang_id) === $j->id)>{{ $j->nama }}</option>
                @endforeach
            </select>
            @error('jenjang_id') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="tahun_masuk">Tahun masuk</label>
            <input type="number" name="tahun_masuk" id="tahun_masuk" min="1400" max="2100"
                   value="{{ old('tahun_masuk', $santri->tahun_masuk) }}" class="form-input" required>
            @error('tahun_masuk') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="status">Status</label>
            <select name="status" id="status" class="form-select">
                @foreach (App\Models\Santri::STATUS as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('status', $santri->status) === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="pembimbing_id">Ustaz pembimbing</label>
            <select name="pembimbing_id" id="pembimbing_id" class="form-select">
                <option value="">— Belum ditentukan —</option>
                @foreach ($ustaz as $u)
                    <option value="{{ $u->id }}" @selected((int) old('pembimbing_id', $santri->pembimbing_id) === $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="kamar">Kamar</label>
            <input type="text" name="kamar" id="kamar" value="{{ old('kamar', $santri->kamar) }}" class="form-input" placeholder="Misal: A-12">
        </div>
        <div>
            <label class="form-label" for="asrama">Asrama</label>
            <input type="text" name="asrama" id="asrama" value="{{ old('asrama', $santri->asrama) }}" class="form-input" placeholder="Misal: Asrama Al-Farabi">
        </div>
    </div>

    <div class="kartu-kepala border-y border-[#f1ead9]">
        <span class="kartu-judul">Data wali {{ $waliWajib ? '(wajib)' : '(opsional)' }}</span>
    </div>
    <div class="kartu-isi grid gap-4 sm:grid-cols-2">
        <div>
            <label class="form-label" for="nama_wali">Nama wali</label>
            <input type="text" name="nama_wali" id="nama_wali" value="{{ old('nama_wali', $santri->nama_wali) }}"
                   class="form-input @error('nama_wali') salah @enderror">
            @error('nama_wali') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="telepon_wali">Telepon wali</label>
            <input type="text" name="telepon_wali" id="telepon_wali" value="{{ old('telepon_wali', $santri->telepon_wali) }}"
                   class="form-input @error('telepon_wali') salah @enderror">
            @error('telepon_wali') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label class="form-label" for="wali_user_id">Akun wali terhubung</label>
            <select name="wali_user_id" id="wali_user_id" class="form-select">
                <option value="">— Tidak dihubungkan —</option>
                @foreach ($waliUser as $w)
                    <option value="{{ $w->id }}" @selected((int) old('wali_user_id', $santri->wali_user_id) === $w->id)>{{ $w->name }} ({{ $w->email }})</option>
                @endforeach
            </select>
            <p class="form-bantuan">Wali hanya bisa melihat data anaknya bila akun dihubungkan di sini dan fitur wali diaktifkan.</p>
        </div>
        <div class="sm:col-span-2">
            <label class="form-label" for="catatan">Catatan</label>
            <textarea name="catatan" id="catatan" rows="3" class="form-textarea">{{ old('catatan', $santri->catatan) }}</textarea>
        </div>
    </div>

    <div class="kartu-isi border-t border-[#f1ead9] flex flex-wrap gap-2">
        <a href="{{ $edit ? route('santri.show', $santri) : route('santri.index') }}" class="btn btn-garis">Batal</a>
        <button type="submit" class="btn btn-utama ml-auto">{{ $edit ? 'Simpan perubahan' : 'Simpan santri' }}</button>
    </div>
</form>
@endsection

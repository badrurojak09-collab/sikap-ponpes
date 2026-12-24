@extends('layouts.app')

@php $edit = $pengguna->exists; @endphp

@section('judul', $edit ? 'Ubah Akun' : 'Tambah Akun')
@section('subjudul', $edit ? $pengguna->email : 'Buat akun baru dengan peran tertentu')

@section('isi')
<form method="POST" action="{{ $edit ? route('pengguna.update', $pengguna) : route('pengguna.store') }}" class="kartu max-w-2xl">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="kartu-kepala"><span class="kartu-judul">Data akun</span></div>
    <div class="kartu-isi grid gap-4 sm:grid-cols-2">
        <div>
            <label class="form-label" for="name">Nama</label>
            <input type="text" name="name" id="name" class="form-input @error('name') salah @enderror" value="{{ old('name', $pengguna->name) }}" required>
            @error('name') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="email">Email</label>
            <input type="email" name="email" id="email" class="form-input @error('email') salah @enderror" value="{{ old('email', $pengguna->email) }}" required>
            @error('email') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="role">Peran</label>
            <select name="role" id="role" class="form-select">
                @foreach ($role as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('role', $pengguna->role) === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="telepon">Telepon</label>
            <input type="text" name="telepon" id="telepon" class="form-input" value="{{ old('telepon', $pengguna->telepon) }}">
        </div>
        <div class="sm:col-span-2">
            <label class="form-label" for="password">Kata sandi {{ $edit ? '(kosongkan bila tidak diubah)' : '' }}</label>
            <input type="password" name="password" id="password" class="form-input @error('password') salah @enderror" autocomplete="new-password">
            @error('password') <p class="form-galat">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $pengguna->aktif ?? true))> Akun aktif
        </label>
    </div>
    <div class="kartu-isi border-t border-[#f1ead9] flex gap-2">
        <a href="{{ route('pengguna.index') }}" class="btn btn-garis">Batal</a>
        <button type="submit" class="btn btn-utama ml-auto">{{ $edit ? 'Simpan perubahan' : 'Buat akun' }}</button>
    </div>
</form>
@endsection

@extends('layouts.guest')

@section('judul', 'Masuk')
@section('isi')
<div class="login-latar">
    <div class="w-full max-w-4xl grid lg:grid-cols-2 rounded-2xl overflow-hidden shadow-2xl bg-white">
        <div class="hidden lg:flex flex-col justify-between p-8" style="background:linear-gradient(160deg,#065f46,#053b2c)">
            <div>
                <div class="w-12 h-12 rounded-2xl grid place-items-center text-2xl font-extrabold mb-4" style="background:linear-gradient(135deg,#d4af37,#b48a3c);color:#053b2c">S</div>
                <h1 class="text-2xl font-extrabold text-white leading-tight">SIKAP Ponpes</h1>
                <p class="text-emerald-100/85 text-sm mt-2">
                    Sistem Kedisiplinan Pondok Pesantren. Catat pelanggaran, hitung poin, dan terbitkan Surat Peringatan secara berjenjang.
                </p>
            </div>
            <ul class="text-[13px] text-emerald-100/90 space-y-2 mt-8">
                <li>&#10003; Poin tahun berjalan dan akumulasi mondok terpisah</li>
                <li>&#10003; Approval SP oleh Keamanan lalu Pengasuh</li>
                <li>&#10003; Arsip tahunan otomatis saat pergantian tahun ajaran</li>
                <li>&#10003; Audit log setiap perubahan data penting</li>
            </ul>
        </div>

        <div class="p-7 sm:p-9">
            <div class="lg:hidden flex items-center gap-2 mb-6">
                <div class="w-10 h-10 rounded-xl grid place-items-center font-extrabold" style="background:linear-gradient(135deg,#d4af37,#b48a3c);color:#053b2c">S</div>
                <div>
                    <div class="font-extrabold text-[#065f46]">SIKAP Ponpes</div>
                    <div class="text-[11px] teks-redup">Sistem Kedisiplinan Santri</div>
                </div>
            </div>

            <h2 class="text-xl font-bold text-[#053b2c]">Masuk ke akun Anda</h2>
            <p class="text-sm teks-redup mt-1">Gunakan email dan kata sandi yang diberikan pengelola pondok.</p>

            <div class="garis-emas my-5"></div>

            @if ($errors->any())
                <div class="notif notif-galat">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.proses') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="form-input @error('email') salah @enderror" placeholder="nama@ponpes.sch.id">
                </div>
                <div>
                    <label class="form-label" for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="form-input @error('password') salah @enderror" placeholder="••••••••">
                </div>
                <label class="flex items-center gap-2 text-sm text-[#33473f]">
                    <input type="checkbox" name="ingat" value="1" class="rounded border-[#d8e3dd]">
                    Ingat saya
                </label>
                <button type="submit" class="btn btn-utama w-full">Masuk</button>
            </form>

            <p class="text-[11px] teks-redup mt-6 leading-relaxed">
                Akun demo (sandi <strong>Ponpes123!</strong>): admin@ponpes.test, keamanan@ponpes.test, ustaz@ponpes.test,
                pengasuh@ponpes.test, pemilik@ponpes.test, wali@ponpes.test.
            </p>
        </div>
    </div>
</div>
@endsection

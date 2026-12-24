<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') — SIKAP Ponpes</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('kepala')
</head>
<body>
<div class="app-shell flex">
    <div class="overlay-sidebar" data-drawer-tutup></div>

    @include('layouts.partials.sidebar')

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="topbar">
            <div class="flex items-center gap-3 px-4 sm:px-6 py-3">
                <button type="button" data-drawer-toggle class="btn btn-garis btn-kecil lg:hidden" aria-label="Buka menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/>
                    </svg>
                    Menu
                </button>
                <div class="flex-1 min-w-0">
                    <h1 class="text-base sm:text-lg font-bold text-[#065f46] truncate">@yield('judul', 'Dashboard')</h1>
                    @hasSection('subjudul')
                        <p class="text-xs teks-redup truncate">@yield('subjudul')</p>
                    @endif
                </div>
                <div class="hidden sm:flex items-center gap-2 text-right">
                    <div>
                        <div class="text-sm font-semibold text-[#053b2c]">{{ auth()->user()->name }}</div>
                        <div class="text-[11px] teks-redup">{{ auth()->user()->labelRole() }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-garis btn-kecil" type="submit">Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 sm:px-6 py-5 sm:py-7 max-w-[1400px] w-full mx-auto">
            @if (session('sukses'))
                <div class="notif notif-sukses" data-notif>{{ session('sukses') }}</div>
            @endif
            @if (session('galat'))
                <div class="notif notif-galat" data-notif>{{ session('galat') }}</div>
            @endif
            @if ($errors->any())
                <div class="notif notif-galat">
                    <strong>Periksa kembali isian Anda:</strong>
                    <ul class="list-disc pl-5 mt-1">
                        @foreach ($errors->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('isi')
        </main>

        <footer class="px-4 sm:px-6 py-4 text-[11px] teks-redup border-t border-[#f1ead9]">
            SIKAP Ponpes — Sistem Kedisiplinan Pondok Pesantren.
        </footer>
    </div>
</div>
@livewireScripts
@stack('skrip')
</body>
</html>

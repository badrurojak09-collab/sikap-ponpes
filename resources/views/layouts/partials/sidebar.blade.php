@php
    $u = auth()->user();
    $aktif = fn (string $pola) => request()->routeIs($pola) ? 'aktif' : '';
@endphp

<aside class="sidebar" aria-label="Navigasi utama">
    <div class="px-4 py-4 border-b border-white/10">
        <div class="flex items-center gap-2">
            <div class="w-9 h-9 rounded-xl grid place-items-center font-extrabold" style="background:linear-gradient(135deg,#d4af37,#b48a3c);color:#053b2c">S</div>
            <div>
                <div class="font-extrabold text-white leading-tight">SIKAP Ponpes</div>
                <div class="text-[11px] text-emerald-100/80">Sistem Kedisiplinan Santri</div>
            </div>
        </div>
    </div>

    <nav class="flex-1 py-3 text-sm">
        @if ($u->isWali())
            <div class="sidebar-judul">Wali Santri</div>
            <a href="{{ route('wali.dashboard') }}" class="sidebar-link {{ $aktif('wali.*') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 11l9-8 9 8M5 10v10h14V10" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Anak Saya
            </a>
            <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('form-keluar').submit();" class="sidebar-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M15 12H4m0 0l4-4m-4 4l4 4M14 4h5v16h-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Keluar
            </a>
        @else
            <div class="sidebar-judul">Utama</div>
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ $aktif('dashboard') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 13h6V4H4v9zm0 7h6v-4H4v4zm10 0h6v-9h-6v9zm0-16v4h6V4h-6z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Dashboard
            </a>

            @if (in_array($u->role, ['admin', 'keamanan', 'pengasuh', 'pemilik']))
                <a href="{{ route('analitik') }}" class="sidebar-link {{ $aktif('analitik') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 20V10m6 10V4m6 16v-7m-12 7h16" stroke-linecap="round"/></svg>
                    Analitik &amp; Rekap
                </a>
            @endif

            @if ($u->isStaf())
                <div class="sidebar-judul">Kedisiplinan</div>
                <a href="{{ route('pelanggaran.index') }}" class="sidebar-link {{ $aktif('pelanggaran.*') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 9v4m0 4h.01M10.3 3.9L2.6 17.4A1.5 1.5 0 003.9 19.7h16.2a1.5 1.5 0 001.3-2.3L13.7 3.9a1.5 1.5 0 00-2.6 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Pelanggaran
                </a>
                <a href="{{ route('sp.index') }}" class="sidebar-link {{ $aktif('sp.*') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h10l3 3v15H7V3zm3 7h7M10 14h7M10 18h4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Surat Peringatan
                    @if ($u->isKeamanan() && ($antreanKeamanan ?? 0) > 0)
                        <span class="ml-auto text-[10px] font-bold rounded-full px-2 py-0.5" style="background:#d4af37;color:#053b2c">{{ $antreanKeamanan }}</span>
                    @endif
                    @if ($u->isPengasuh() && ($antreanPengasuh ?? 0) > 0)
                        <span class="ml-auto text-[10px] font-bold rounded-full px-2 py-0.5" style="background:#d4af37;color:#053b2c">{{ $antreanPengasuh }}</span>
                    @endif
                </a>
                <a href="{{ route('santri.index') }}" class="sidebar-link {{ $aktif('santri.*') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Santri
                </a>

                @if (in_array($u->role, ['admin', 'keamanan', 'pengasuh']))
                    <a href="{{ route('sanksi.index') }}" class="sidebar-link {{ $aktif('sanksi.*') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l7 4v5c0 4.5-3 8-7 9-4-1-7-4.5-7-9V7l7-4z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Sanksi &amp; Pembinaan
                    </a>
                @endif
            @endif

            @if ($u->isPemilik())
                <div class="sidebar-judul">Eksekutif</div>
                <a href="{{ route('sp.index') }}" class="sidebar-link {{ $aktif('sp.*') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h10l3 3v15H7V3zm3 7h7M10 14h7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Ringkasan SP
                </a>
            @endif

            @if ($u->isAdmin())
                <div class="sidebar-judul">Master Data</div>
                <a href="{{ route('santri.index') }}" class="sidebar-link {{ $aktif('santri.*') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Data Santri
                </a>
                <a href="{{ route('master.jenjang') }}" class="sidebar-link {{ $aktif('master.jenjang') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h10" stroke-linecap="round"/></svg>
                    Klaster Jenjang
                </a>
                <a href="{{ route('master.tahun-ajaran') }}" class="sidebar-link {{ $aktif('master.tahun-ajaran') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 10h18" stroke-linecap="round"/></svg>
                    Tahun Ajaran
                </a>
                <a href="{{ route('master.kategori') }}" class="sidebar-link {{ $aktif('master.kategori') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/></svg>
                    Kategori &amp; Poin
                </a>
                <a href="{{ route('master.template') }}" class="sidebar-link {{ $aktif('master.template') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h9l4 4v14H6V3zm3 9h7M9 16h7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Template Surat SP
                </a>
                <a href="{{ route('master.pengaturan') }}" class="sidebar-link {{ $aktif('master.pengaturan') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-3a7.4 7.4 0 00-.1-1.2l2-1.5-2-3.4-2.3 1a7.5 7.5 0 00-2-1.2L14.6 3h-4l-.4 2.7a7.5 7.5 0 00-2 1.2l-2.3-1-2 3.4 2 1.5a7.4 7.4 0 000 2.4l-2 1.5 2 3.4 2.3-1a7.5 7.5 0 002 1.2l.4 2.7h4l.4-2.7a7.5 7.5 0 002-1.2l2.3 1 2-3.4-2-1.5c.1-.4.1-.8.1-1.2z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Pengaturan Sistem
                </a>

                <div class="sidebar-judul">Administrasi</div>
                <a href="{{ route('pengguna.index') }}" class="sidebar-link {{ $aktif('pengguna.*') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zm11 10v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Akun Pengguna
                </a>
                <a href="{{ route('audit.index') }}" class="sidebar-link {{ $aktif('audit.*') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 004 0M9 5a2 2 0 004 0m-4 8h6m-6 4h4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Audit Log
                </a>
            @endif

            <form method="POST" action="{{ route('logout') }}" id="form-keluar" class="hidden">@csrf</form>
            <div class="mt-3 border-t border-white/10 pt-2">
                <button type="submit" form="form-keluar" class="sidebar-link w-full text-left">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M15 12H4m0 0l4-4m-4 4l4 4M14 4h5v16h-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Keluar
                </button>
            </div>
        @endif
    </nav>

    <div class="px-4 py-3 text-[11px] text-emerald-100/70 border-t border-white/10">
        &copy; {{ now()->year }} Pondok Pesantren
    </div>
</aside>

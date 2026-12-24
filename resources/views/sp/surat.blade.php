<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Peringatan {{ $sp->level }} — {{ $santri?->nama }}</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #f1f0e9; }
        body { font-family: 'Times New Roman', Times, Georgia, serif; color: #111; font-size: 12pt; line-height: 1.55; }
        .halaman { background: #fff; width: 21cm; min-height: 29.7cm; margin: 1.2cm auto; padding: 1.4cm 1.8cm; box-shadow: 0 8px 24px rgba(0,0,0,.12); }
        .kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 6px; margin-bottom: 14px; }
        .kop .nama { font-size: 15pt; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; }
        .kop .sub { font-size: 10pt; }
        .judul { text-align: center; font-weight: 700; text-decoration: underline; font-size: 13pt; letter-spacing: .05em; margin: 6px 0 2px; }
        .nomor { text-align: center; font-size: 11pt; margin-bottom: 16px; }
        .isi { text-align: justify; }
        .isi p { margin: 0 0 8px; }
        .isi ul { margin: 4px 0 10px 18px; padding: 0; }
        .tanda-tangan { display: flex; justify-content: space-between; gap: 12px; margin-top: 28px; text-align: center; font-size: 11pt; }
        .tanda-tangan > div { width: 42%; }
        .tanda-tangan .ruang { height: 2.4cm; }
        .tanda-tangan .nama { font-weight: 700; text-decoration: underline; }
        .kaki { margin-top: 24px; font-size: 9.5pt; color: #333; border-top: 1px solid #ddd; padding-top: 8px; }
        .alat { max-width: 21cm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; font-family: Arial, sans-serif; }
        .alat a, .alat button { font: inherit; font-size: 13px; padding: 8px 14px; border-radius: 6px; border: 1px solid #065f46; background: #065f46; color: #fff; cursor: pointer; text-decoration: none; }
        .alat .garis { background: #fff; color: #065f46; }
        @page { size: A4; margin: 0; }
        @media print {
            body { background: #fff; }
            .alat { display: none !important; }
            .halaman { width: 100%; min-height: auto; margin: 0; padding: 1.2cm 1.6cm; box-shadow: none; }
        }
        @media (max-width: 767px) {
            .halaman { width: 100%; margin: 0; padding: 18px; min-height: auto; }
        }
    </style>
</head>
<body>
@if (! empty($modeCetak))
    <div class="alat">
        <a class="garis" href="{{ route('sp.show', $sp) }}">Kembali</a>
        <a class="garis" href="{{ route('sp.pdf', $sp) }}">Unduh PDF</a>
        <button type="button" onclick="window.print()">Cetak</button>
    </div>
@endif

<div class="halaman">
    <div class="kop">
        {!! nl2br(strip_tags($kop, '<br><strong><b><span>')) !!}
    </div>

    <div class="judul">SURAT PERINGATAN {{ strtoupper($sp->level) }}</div>
    <div class="nomor">Nomor: {{ $sp->nomor_surat ?? '—' }}</div>

    <div class="isi">
        {!! nl2br(strip_tags($isi, '<br><b><strong><i><u>')) !!}
    </div>

    <div class="tanda-tangan">
        <div>
            <div>Mengetahui,</div>
            <div>{{ $jabatan_keamanan }}</div>
            <div class="ruang"></div>
            <div class="nama">{{ $nama_keamanan }}</div>
        </div>
        <div>
            <div>{{ $tanggal->translatedFormat('d F Y') }}</div>
            <div>{{ $jabatan_pengasuh }}</div>
            <div class="ruang"></div>
            <div class="nama">{{ $nama_pengasuh }}</div>
        </div>
    </div>

    @if (! empty($catatan_kaki))
        <div class="kaki">{!! nl2br(strip_tags($catatan_kaki, '<br><b><strong>')) !!}</div>
    @endif
</div>
</body>
</html>

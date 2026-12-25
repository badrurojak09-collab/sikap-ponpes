@extends('layouts.app')

@section('judul', 'Detail Pelanggaran')
@section('subjudul', $pelanggaran->santri?->nama.' • '.$pelanggaran->tanggal?->format('d/m/Y'))

@section('isi')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="kartu lg:col-span-2">
        <div class="kartu-kepala">
            <span class="kartu-judul">{{ $pelanggaran->kategori?->nama }}</span>
            <span class="lencana lencana-{{ $pelanggaran->tingkat }}">{{ $pelanggaran->labelTingkat() }}</span>
        </div>
        <div class="kartu-isi space-y-4">
            <dl class="grid sm:grid-cols-2 gap-3 text-sm">
                <div><dt class="teks-redup text-xs">Santri</dt><dd class="font-semibold">
                    <a href="{{ route('santri.show', $pelanggaran->santri_id) }}" class="text-[#065f46] hover:underline">{{ $pelanggaran->santri?->nama }}</a>
                </dd></div>
                <div><dt class="teks-redup text-xs">NIS</dt><dd>{{ $pelanggaran->santri?->nis }}</dd></div>
                <div><dt class="teks-redup text-xs">Jenjang</dt><dd>{{ $pelanggaran->santri?->jenjang?->nama }}</dd></div>
                <div><dt class="teks-redup text-xs">Tahun ajaran</dt><dd>{{ $pelanggaran->tahunAjaran?->nama }}</dd></div>
                <div><dt class="teks-redup text-xs">Poin</dt><dd class="font-bold text-[#065f46]">{{ $pelanggaran->poin }}</dd></div>
                <div><dt class="teks-redup text-xs">Dicatat oleh</dt><dd>{{ $pelanggaran->pencatat?->name ?? '-' }}</dd></div>
                <div><dt class="teks-redup text-xs">Status</dt><dd>{{ ucfirst($pelanggaran->status) }}</dd></div>
                <div><dt class="teks-redup text-xs">Tanggal kejadian</dt><dd>{{ $pelanggaran->tanggal?->format('d F Y') }}</dd></div>
            </dl>

            <div>
                <h3 class="text-sm font-bold text-[#053b2c] mb-1">Catatan</h3>
                <p class="text-sm whitespace-pre-line">{{ $pelanggaran->catatan ?: '—' }}</p>
            </div>

            @if ($pelanggaran->bukti_path)
                <div>
                    <h3 class="text-sm font-bold text-[#053b2c] mb-2">Bukti</h3>
                    <a href="{{ \Illuminate\Support\Facades\Storage::url($pelanggaran->bukti_path) }}" target="_blank" rel="noopener">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($pelanggaran->bukti_path) }}" alt="Bukti pelanggaran"
                             class="rounded-lg border border-[#f1ead9] max-h-72 object-contain">
                    </a>
                </div>
            @endif
        </div>
    </div>

    <div class="space-y-4">
        <div class="kartu">
            <div class="kartu-kepala"><span class="kartu-judul">Poin santri</span></div>
            <div class="kartu-isi text-sm space-y-2">
                <div class="flex justify-between"><span class="teks-redup">Tahun ini</span><strong>{{ $pelanggaran->santri?->poin_tahun_ini }}</strong></div>
                <div class="flex justify-between"><span class="teks-redup">Akumulasi mondok</span><strong>{{ $pelanggaran->santri?->poin_akumulasi }}</strong></div>
                <div class="flex justify-between"><span class="teks-redup">SP aktif</span><strong>{{ $pelanggaran->santri?->sp_level_aktif ? 'SP '.$pelanggaran->santri->sp_level_aktif : '-' }}</strong></div>
            </div>
        </div>

        @include('sp._rekomendasi', ['rekomendasi' => $rekomendasi])

        @if (auth()->user()->isAdmin() && $pelanggaran->status !== 'dibatalkan')
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Override poin (admin)</span></div>
                <form method="POST" action="{{ route('pelanggaran.poin', $pelanggaran) }}" class="kartu-isi space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="form-label" for="poin">Poin baru</label>
                        <input type="number" name="poin" id="poin" min="0" max="500" value="{{ old('poin', $pelanggaran->poin) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label" for="alasan">Alasan penyesuaian</label>
                        <input type="text" name="alasan" id="alasan" class="form-input" placeholder="Contoh: hasil verifikasi ulang">
                    </div>
                    <button class="btn btn-emas w-full" type="submit">Simpan &amp; catat audit</button>
                </form>
            </div>

            <form method="POST" action="{{ route('pelanggaran.batalkan', $pelanggaran) }}" class="kartu"
                  data-konfirmasi="Batalkan pelanggaran ini? Poin santri dihitung ulang.">
                @csrf
                @method('DELETE')
                <div class="kartu-isi space-y-3">
                    <label class="form-label" for="alasan-batal">Alasan pembatalan</label>
                    <input type="text" name="alasan" id="alasan-batal" class="form-input">
                    <button class="btn btn-bahaya w-full" type="submit">Batalkan pelanggaran</button>
                </div>
            </form>
        @endif

        <a href="{{ route('pelanggaran.index') }}" class="btn btn-garis w-full">Kembali ke daftar</a>
    </div>
</div>
@endsection

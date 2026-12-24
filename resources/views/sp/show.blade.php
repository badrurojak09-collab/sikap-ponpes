@extends('layouts.app')

@php
    $u = auth()->user();
@endphp

@section('judul', 'SP '.$sp->level.' — '.$sp->santri?->nama)
@section('subjudul', $sp->nomor_surat ? 'Nomor '.$sp->nomor_surat : 'Belum bernomor (draft)')

@section('isi')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 space-y-4">
        <div class="kartu">
            <div class="kartu-kepala">
                <span class="kartu-judul">Ringkasan SP</span>
                <span class="lencana {{ $sp->kelasStatus() }}">{{ $sp->labelStatus() }}</span>
            </div>
            <div class="kartu-isi grid sm:grid-cols-2 gap-3 text-sm">
                <div><div class="teks-redup text-xs">Santri</div><div class="font-semibold">
                    <a href="{{ route('santri.show', $sp->santri_id) }}" class="text-[#065f46] hover:underline">{{ $sp->santri?->nama }}</a>
                </div></div>
                <div><div class="teks-redup text-xs">NIS</div><div>{{ $sp->santri?->nis }}</div></div>
                <div><div class="teks-redup text-xs">Jenjang</div><div>{{ $sp->santri?->jenjang?->nama }}</div></div>
                <div><div class="teks-redup text-xs">Tahun ajaran</div><div>{{ $sp->tahunAjaran?->nama }}</div></div>
                <div><div class="teks-redup text-xs">Poin tahun ini</div><div class="font-bold text-[#065f46]">{{ $sp->poin_tahun_ini }}</div></div>
                <div><div class="teks-redup text-xs">Poin akumulasi</div><div>{{ $sp->poin_akumulasi }}</div></div>
                <div><div class="teks-redup text-xs">Poin pemicu ambang</div><div>{{ $sp->poin_pemicu }}</div></div>
                <div><div class="teks-redup text-xs">Tanggal terbit</div><div>{{ $sp->tanggal_terbit?->format('d F Y') ?? '—' }}</div></div>
                <div class="sm:col-span-2"><div class="teks-redup text-xs">Alasan</div><div class="whitespace-pre-line">{{ $sp->alasan ?: '—' }}</div></div>
            </div>
        </div>

        <div class="kartu">
            <div class="kartu-kepala"><span class="kartu-judul">Pelanggaran tahun ajaran ini</span></div>
            <div class="kartu-isi p-0">
                <div class="tabel-gulir">
                    <table class="tabel tabel-kartu">
                        <thead><tr><th>Tanggal</th><th>Kategori</th><th>Tingkat</th><th>Poin</th></tr></thead>
                        <tbody>
                        @forelse ($pelanggaran as $p)
                            <tr>
                                <td data-label="Tanggal">{{ $p->tanggal?->format('d/m/Y') }}</td>
                                <td data-label="Kategori">{{ $p->kategori?->nama }}</td>
                                <td data-label="Tingkat"><span class="lencana lencana-{{ $p->tingkat }}">{{ $p->labelTingkat() }}</span></td>
                                <td data-label="Poin">{{ $p->poin }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-5 teks-redup">Tidak ada data.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="kartu">
            <div class="kartu-kepala"><span class="kartu-judul">Jejak persetujuan</span></div>
            <div class="kartu-isi space-y-3">
                @forelse ($sp->persetujuan as $log)
                    <div class="flex gap-3 text-sm">
                        <div class="w-2 h-2 rounded-full mt-1.5" style="background:#b48a3c"></div>
                        <div class="flex-1">
                            <div class="flex flex-wrap gap-2 items-center">
                                <strong>{{ $log->labelAksi() }}</strong>
                                <span class="text-[11px] teks-redup">{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                                <span class="text-[11px] teks-redup">oleh {{ $log->user?->name ?? 'Sistem' }}</span>
                            </div>
                            @if ($log->catatan) <p class="text-xs mt-0.5">{{ $log->catatan }}</p> @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm teks-redup">Belum ada riwayat persetujuan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="space-y-4">
        @can('cetak', $sp)
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Surat</span></div>
                <div class="kartu-isi flex flex-wrap gap-2">
                    <a href="{{ route('sp.cetak', $sp) }}" target="_blank" rel="noopener" class="btn btn-utama">Cetak surat</a>
                    <a href="{{ route('sp.pdf', $sp) }}" class="btn btn-emas">Unduh PDF</a>
                </div>
            </div>
        @endcan

        @can('verifikasi', $sp)
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Verifikasi Keamanan</span></div>
                <form method="POST" action="{{ route('sp.verifikasi', $sp) }}" class="kartu-isi space-y-3">
                    @csrf
                    <textarea name="catatan" rows="2" class="form-textarea" placeholder="Catatan verifikasi (opsional)"></textarea>
                    <button class="btn btn-utama w-full" type="submit">Verifikasi &amp; teruskan ke Pengasuh</button>
                </form>
            </div>
        @endcan

        @can('setujui', $sp)
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Approval Pengasuh</span></div>
                <form method="POST" action="{{ route('sp.setujui', $sp) }}" class="kartu-isi space-y-3">
                    @csrf
                    <textarea name="catatan" rows="2" class="form-textarea" placeholder="Catatan Pengasuh (opsional)"></textarea>
                    <button class="btn btn-emas w-full" type="submit">Setujui &amp; terbitkan SP</button>
                </form>
            </div>
        @endcan

        @can('ajukan', $sp)
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Ajukan ke Keamanan</span></div>
                <form method="POST" action="{{ route('sp.ajukan', $sp) }}" class="kartu-isi space-y-3">
                    @csrf
                    <textarea name="catatan" rows="2" class="form-textarea" placeholder="Catatan pengajuan (opsional)"></textarea>
                    <button class="btn btn-utama w-full" type="submit">Ajukan SP</button>
                </form>
            </div>
        @endcan

        @can('tolak', $sp)
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Tolak SP</span></div>
                <form method="POST" action="{{ route('sp.tolak', $sp) }}" class="kartu-isi space-y-3">
                    @csrf
                    <textarea name="alasan" rows="2" class="form-textarea" placeholder="Alasan penolakan (wajib)" required></textarea>
                    <button class="btn btn-bahaya w-full" type="submit">Tolak</button>
                </form>
            </div>
        @endcan

        @can('batalkan', $sp)
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Batalkan SP</span></div>
                <form method="POST" action="{{ route('sp.batalkan', $sp) }}" class="kartu-isi space-y-3"
                      data-konfirmasi="Batalkan SP ini?">
                    @csrf
                    <input type="text" name="alasan" class="form-input" placeholder="Alasan pembatalan (opsional)">
                    <button class="btn btn-bahaya w-full" type="submit">Batalkan SP</button>
                </form>
            </div>
        @endcan

        @if ($sanksi->isNotEmpty())
            <div class="kartu">
                <div class="kartu-kepala"><span class="kartu-judul">Sanksi terkait</span></div>
                <div class="kartu-isi space-y-2 text-sm">
                    @foreach ($sanksi as $s)
                        <div class="flex justify-between items-center">
                            <span>{{ $s->jenis }}</span>
                            <span class="lencana {{ $s->status === 'berjalan' ? 'lencana-info' : 'lencana-ringan' }}">{{ $s->labelStatus() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <a href="{{ route('sp.index') }}" class="btn btn-garis w-full">Kembali ke daftar SP</a>
    </div>
</div>
@endsection

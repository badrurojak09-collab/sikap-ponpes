@extends('layouts.app')

@section('judul', 'Anak Saya')
@section('subjudul', $tahunAjaran?->nama ? 'Tahun ajaran '.$tahunAjaran->nama : 'Belum ada tahun ajaran aktif')

@section('isi')
@if ($anak->isEmpty())
    <div class="kartu kartu-isi">
        <p class="text-sm teks-redup">Belum ada data santri yang terhubung dengan akun Anda. Hubungi pengelola pondok untuk menghubungkan akun.</p>
    </div>
@else
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach ($anak as $s)
            <div class="kartu">
                <div class="kartu-kepala">
                    <div>
                        <div class="kartu-judul">{{ $s->nama }}</div>
                        <div class="text-xs teks-redup">{{ $s->jenjang?->nama }} • {{ $s->nis }}</div>
                    </div>
                    @if ($s->sp_level_aktif > 0)
                        <span class="lencana lencana-emas">SP {{ $s->sp_level_aktif }}</span>
                    @endif
                </div>
                <div class="kartu-isi space-y-2 text-sm">
                    <div class="flex justify-between"><span class="teks-redup">Poin tahun ini</span><strong>{{ $s->poin_tahun_ini }}</strong></div>
                    <div class="flex justify-between"><span class="teks-redup">Akumulasi</span><span>{{ $s->poin_akumulasi }}</span></div>
                    <a href="{{ route('wali.santri', $s) }}" class="btn btn-utama w-full mt-2">Lihat riwayat</a>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

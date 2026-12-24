@extends('layouts.app')

@php
    $u = auth()->user();
    $pemilik = $u->isPemilik();
@endphp

@section('judul', $pemilik ? 'Executive Dashboard' : 'Dashboard Kedisiplinan')
@section('subjudul', ($tahunAjaran?->nama ? 'Tahun ajaran '.$tahunAjaran->nama : 'Belum ada tahun ajaran aktif'))

@section('isi')
<form method="GET" class="kartu kartu-isi mb-5 flex flex-wrap items-end gap-3">
    <div class="w-full sm:w-52">
        <label class="form-label" for="jenjang_id">Klaster jenjang</label>
        <select name="jenjang_id" id="jenjang_id" class="form-select" onchange="this.form.submit()">
            <option value="">Semua jenjang</option>
            @foreach ($jenjang as $j)
                <option value="{{ $j->id }}" @selected($jenjangId === $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="w-full sm:w-48">
        <label class="form-label" for="tahun_ajaran_id">Tahun ajaran</label>
        <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select" onchange="this.form.submit()">
            @foreach ($daftarTahun as $t)
                <option value="{{ $t->id }}" @selected($tahunAjaran?->id === $t->id)>{{ $t->nama }}{{ $t->aktif ? ' (aktif)' : '' }}</option>
            @endforeach
        </select>
    </div>
    @if ($u->isStaf())
        <a href="{{ route('pelanggaran.create') }}" class="btn btn-utama ml-auto">+ Catat Pelanggaran</a>
    @endif
</form>

<div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 mb-5">
    <div class="kpi">
        <span class="kpi-label">Santri aktif</span>
        <span class="kpi-nilai">{{ number_format($kpi['santri_aktif']) }}</span>
        <span class="kpi-ket">semua status aktif</span>
    </div>
    <div class="kpi kpi-biru">
        <span class="kpi-label">Pelanggaran</span>
        <span class="kpi-nilai">{{ number_format($kpi['pelanggaran']) }}</span>
        <span class="kpi-ket">tahun ajaran ini</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">SP 1 aktif</span>
        <span class="kpi-nilai">{{ $kpi['sp1'] }}</span>
        <span class="kpi-ket">sudah terbit</span>
    </div>
    <div class="kpi kpi-emas">
        <span class="kpi-label">SP 2 aktif</span>
        <span class="kpi-nilai">{{ $kpi['sp2'] }}</span>
        <span class="kpi-ket">sudah terbit</span>
    </div>
    <div class="kpi kpi-merah">
        <span class="kpi-label">SP 3 aktif</span>
        <span class="kpi-nilai">{{ $kpi['sp3'] }}</span>
        <span class="kpi-ket">sudah terbit</span>
    </div>
    <div class="kpi kpi-emas">
        <span class="kpi-label">Menunggu approval</span>
        <span class="kpi-nilai">{{ $kpi['menunggu'] }}</span>
        <span class="kpi-ket">Keamanan &amp; Pengasuh</span>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-4 mb-5">
    <div class="kartu">
        <div class="kartu-kepala">
            <span class="kartu-judul">Komposisi pelanggaran</span>
            <span class="lencana lencana-netral">{{ $tahunAjaran?->nama ?? '-' }}</span>
        </div>
        <div class="kartu-isi">
            <div data-grafik="donat" data-nilai='@json($grafikKomposisi)'></div>
        </div>
    </div>

    <div class="kartu lg:col-span-2">
        <div class="kartu-kepala">
            <span class="kartu-judul">Tren pelanggaran per jenjang</span>
            <span class="text-xs teks-redup">6 bulan terakhir</span>
        </div>
        <div class="kartu-isi">
            <div data-grafik="garis" data-nilai='@json($grafikTren)'></div>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-4">
    <div class="kartu">
        <div class="kartu-kepala">
            <span class="kartu-judul">Santri mendekati ambang SP</span>
            @if ($u->isStaf())
                <a href="{{ route('santri.index') }}" class="btn btn-garis btn-kecil">Lihat semua</a>
            @endif
        </div>
        <div class="kartu-isi p-0 sm:p-0">
            @if (count($berisiko) === 0)
                <p class="p-5 text-sm teks-redup">Belum ada santri yang mendekati ambang SP.</p>
            @else
                <div class="tabel-gulir">
                    <table class="tabel tabel-kartu">
                        <thead>
                            <tr><th>Santri</th><th>Jenjang</th><th>Poin</th><th>Menuju SP</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($berisiko as $baris)
                            <tr>
                                <td data-label="Santri">
                                    @if ($u->isStaf())
                                        <a href="{{ route('santri.show', $baris['santri']) }}" class="font-semibold text-[#065f46] hover:underline">{{ $baris['santri']->nama }}</a>
                                    @else
                                        {{ $baris['santri']->nama }}
                                    @endif
                                    <div class="text-[11px] teks-redup">{{ $baris['santri']->nis }}</div>
                                </td>
                                <td data-label="Jenjang">{{ $baris['santri']->jenjang?->nama }}</td>
                                <td data-label="Poin">
                                    <strong>{{ $baris['santri']->poin_tahun_ini }}</strong>
                                    <span class="text-[11px] teks-redup">/ {{ $baris['target'] }}</span>
                                </td>
                                <td data-label="Menuju SP" class="min-w-[8rem]">
                                    <div class="progres">
                                        <div class="progres-isi" style="width: {{ $baris['persen'] }}%; background: {{ $baris['persen'] >= 90 ? '#dc2626' : ($baris['persen'] >= 60 ? '#d4af37' : '#047857') }}"></div>
                                    </div>
                                    <div class="text-[11px] teks-redup mt-1">{{ $baris['selisih'] }} poin lagi</div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala">
            <span class="kartu-judul">Ringkasan SP terbaru</span>
            <span class="lencana lencana-netral">{{ $spTerbaru->count() }} data</span>
        </div>
        <div class="kartu-isi p-0">
            @if ($spTerbaru->isEmpty())
                <p class="p-5 text-sm teks-redup">Belum ada surat peringatan pada tahun ajaran ini.</p>
            @else
                <div class="tabel-gulir">
                    <table class="tabel tabel-kartu">
                        <thead><tr><th>Santri</th><th>Level</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($spTerbaru as $sp)
                            <tr>
                                <td data-label="Santri">
                                    <div class="font-semibold">{{ $sp->santri?->nama }}</div>
                                    <div class="text-[11px] teks-redup">{{ $sp->santri?->jenjang?->nama }}</div>
                                </td>
                                <td data-label="Level"><span class="lencana lencana-emas">SP {{ $sp->level }}</span></td>
                                <td data-label="Status"><span class="lencana {{ $sp->kelasStatus() }}">{{ $sp->labelStatus() }}</span></td>
                                <td data-label="Aksi" class="tanpa-label">
                                    <a href="{{ route('sp.show', $sp) }}" class="btn btn-garis btn-kecil">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

@if ($pemilik)
    <div class="notif notif-info mt-5">
        Anda membuka dashboard sebagai Pemilik Yayasan (read-only). Data di sini hanya untuk pemantauan, tanpa aksi input atau ubah data.
    </div>
@endif
@endsection

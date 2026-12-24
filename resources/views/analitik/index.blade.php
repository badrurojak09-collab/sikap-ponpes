@extends('layouts.app')

@section('judul', 'Analitik & Rekap')
@section('subjudul', ($tahunAjaran?->nama ? 'Tahun ajaran '.$tahunAjaran->nama : 'Pilih tahun ajaran'))

@section('isi')
<form method="GET" class="kartu kartu-isi mb-4 flex flex-wrap items-end gap-3">
    <div class="w-full sm:w-52">
        <label class="form-label" for="jenjang_id">Jenjang</label>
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
    <div class="ml-auto flex flex-wrap gap-2">
        <a href="{{ route('ekspor.pelanggaran', ['format' => 'xlsx', 'jenjang_id' => $jenjangId, 'tahun_ajaran_id' => $tahunAjaran?->id]) }}" class="btn btn-garis">XLSX</a>
        <a href="{{ route('ekspor.pelanggaran', ['format' => 'csv', 'jenjang_id' => $jenjangId, 'tahun_ajaran_id' => $tahunAjaran?->id]) }}" class="btn btn-garis">CSV</a>
    </div>
</form>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
    <div class="kpi"><span class="kpi-label">Ringan</span><span class="kpi-nilai">{{ $komposisi['ringan'] }}</span><span class="kpi-ket">{{ $persentase['ringan'] }}% dari total</span></div>
    <div class="kpi kpi-emas"><span class="kpi-label">Sedang</span><span class="kpi-nilai">{{ $komposisi['sedang'] }}</span><span class="kpi-ket">{{ $persentase['sedang'] }}% dari total</span></div>
    <div class="kpi kpi-merah"><span class="kpi-label">Berat</span><span class="kpi-nilai">{{ $komposisi['berat'] }}</span><span class="kpi-ket">{{ $persentase['berat'] }}% dari total</span></div>
    <div class="kpi kpi-biru"><span class="kpi-label">Total</span><span class="kpi-nilai">{{ array_sum($komposisi) }}</span><span class="kpi-ket">pelanggaran tercatat</span></div>
</div>

<div class="grid lg:grid-cols-3 gap-4 mb-4">
    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Komposisi</span></div>
        <div class="kartu-isi"><div data-grafik="donat" data-nilai='@json($grafikKomposisi)'></div></div>
    </div>
    <div class="kartu lg:col-span-2">
        <div class="kartu-kepala"><span class="kartu-judul">Tren per jenjang</span></div>
        <div class="kartu-isi"><div data-grafik="garis" data-nilai='@json($grafikTren)'></div></div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-4">
    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Pelanggaran per jenjang</span></div>
        <div class="kartu-isi space-y-3">
            @php $maks = max(1, $perJenjang->max('jumlah')); @endphp
            @foreach ($perJenjang as $baris)
                <div class="batang-baris">
                    <span class="truncate">{{ $baris['nama'] }}</span>
                    <span class="batang-rel"><span class="batang-isi" style="width: {{ (int) round($baris['jumlah'] / $maks * 100) }}%"></span></span>
                    <strong class="text-right">{{ $baris['jumlah'] }}</strong>
                </div>
                <div class="text-[11px] teks-redup -mt-2">{{ $baris['santri'] }} santri aktif</div>
            @endforeach
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Kategori paling sering</span></div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Kategori</th><th>Jumlah</th><th>Total poin</th></tr></thead>
                    <tbody>
                    @forelse ($kategoriTeratas as $k)
                        <tr>
                            <td data-label="Kategori">{{ $k->kategori?->nama }} <span class="lencana lencana-{{ $k->kategori?->tingkat }}">{{ $k->kategori?->labelTingkat() }}</span></td>
                            <td data-label="Jumlah">{{ $k->jumlah }}</td>
                            <td data-label="Total poin">{{ $k->total_poin }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-5 teks-redup">Belum ada data.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Ringkasan SP aktif</span></div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Santri</th><th>Level</th><th>Nomor</th></tr></thead>
                    <tbody>
                    @forelse ($spAktif as $sp)
                        <tr>
                            <td data-label="Santri">{{ $sp->santri?->nama }} <div class="text-[11px] teks-redup">{{ $sp->santri?->jenjang?->nama }}</div></td>
                            <td data-label="Level"><span class="lencana lencana-emas">SP {{ $sp->level }}</span></td>
                            <td data-label="Nomor" class="text-xs">{{ $sp->nomor_surat }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-5 teks-redup">Belum ada SP terbit.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Santri berisiko</span></div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Santri</th><th>Poin</th><th>Progres</th></tr></thead>
                    <tbody>
                    @forelse ($berisiko as $baris)
                        <tr>
                            <td data-label="Santri">{{ $baris['santri']->nama }} <div class="text-[11px] teks-redup">{{ $baris['santri']->jenjang?->nama }}</div></td>
                            <td data-label="Poin">{{ $baris['santri']->poin_tahun_ini }} / {{ $baris['target'] }}</td>
                            <td data-label="Progres" class="min-w-[7rem]">
                                <div class="progres">
                                    <div class="progres-isi" style="width: {{ $baris['persen'] }}%; background:#b48a3c"></div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-5 teks-redup">Tidak ada santri berisiko.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

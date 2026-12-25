@extends('layouts.app')

@php
    $u = auth()->user();
    $ambang1 = \App\Models\Pengaturan::angka('sp1_poin', 30);
    $ambang2 = \App\Models\Pengaturan::angka('sp2_poin', 60);
    $ambang3 = \App\Models\Pengaturan::angka('sp3_poin', 100);
@endphp

@section('judul', $santri->nama)
@section('subjudul', ($santri->jenjang?->nama ?? '-').' • NIS '.$santri->nis.' • '.$santri->labelStatus())

@section('isi')
<div class="grid lg:grid-cols-3 gap-4 mb-4">
    <div class="kartu lg:col-span-2">
        <div class="kartu-kepala">
            <span class="kartu-judul">Profil santri</span>
            <div class="flex gap-2">
                @if ($u->isAdmin())
                    <a href="{{ route('santri.edit', $santri) }}" class="btn btn-garis btn-kecil">Ubah</a>
                @endif
                <a href="{{ route('pelanggaran.create', ['santri' => $santri->id]) }}" class="btn btn-utama btn-kecil">+ Pelanggaran</a>
            </div>
        </div>
        <div class="kartu-isi grid sm:grid-cols-2 gap-3 text-sm">
            <div><div class="teks-redup text-xs">Jenjang</div><div class="font-semibold">{{ $santri->jenjang?->nama }}</div></div>
            <div><div class="teks-redup text-xs">Tahun masuk</div><div>{{ $santri->tahun_masuk }}</div></div>
            <div><div class="teks-redup text-xs">Kamar / asrama</div><div>{{ trim(($santri->kamar ?? '').' '.($santri->asrama ?? '')) ?: '—' }}</div></div>
            <div><div class="teks-redup text-xs">Ustaz pembimbing</div><div>{{ $santri->pembimbing?->name ?? '—' }}</div></div>
            <div><div class="teks-redup text-xs">Nama wali</div><div>{{ $santri->nama_wali ?: '—' }}</div></div>
            <div><div class="teks-redup text-xs">Telepon wali</div><div>{{ $santri->telepon_wali ?: '—' }}</div></div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Metrik kedisiplinan</span></div>
        <div class="kartu-isi space-y-3">
            <div>
                <div class="flex justify-between text-sm"><span class="teks-redup">Poin tahun ini</span><strong>{{ $santri->poin_tahun_ini }}</strong></div>
                <div class="progres mt-1">
                    <div class="progres-isi" style="width: {{ min(100, (int) round($santri->poin_tahun_ini / max(1, $ambang1) * 100)) }}%; background:#047857"></div>
                </div>
                <div class="text-[11px] teks-redup mt-1">Ambang SP1 = {{ $ambang1 }} poin</div>
            </div>
            <div class="flex justify-between text-sm"><span class="teks-redup">Akumulasi mondok</span><strong>{{ $santri->poin_akumulasi }}</strong></div>
            <div class="flex justify-between text-sm items-center">
                <span class="teks-redup">SP aktif</span>
                @if ($santri->sp_level_aktif > 0)
                    <span class="lencana lencana-emas">SP {{ $santri->sp_level_aktif }}</span>
                @else
                    <span class="lencana lencana-netral">Belum ada</span>
                @endif
            </div>
            <div class="text-[11px] teks-redup">Ambang: SP1 {{ $ambang1 }} • SP2 {{ $ambang2 }} • SP3 {{ $ambang3 }}</div>
        </div>
    </div>
</div>

@include('sp._rekomendasi', ['rekomendasi' => $rekomendasi])

<form method="GET" class="kartu kartu-isi mb-4 flex flex-wrap items-end gap-3">
    <div class="w-full sm:w-56">
        <label class="form-label" for="tahun_ajaran_id">Tahun ajaran riwayat</label>
        <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select" onchange="this.form.submit()">
            @foreach ($daftarTahun as $t)
                <option value="{{ $t->id }}" @selected($tahunAjaran?->id === $t->id)>{{ $t->nama }}{{ $t->aktif ? ' (aktif)' : '' }}</option>
            @endforeach
        </select>
    </div>
    <div class="text-sm teks-redup">
        Ringan {{ $rekap['ringan'] }} poin • Sedang {{ $rekap['sedang'] }} poin • Berat {{ $rekap['berat'] }} poin
    </div>
</form>

<div class="grid lg:grid-cols-2 gap-4">
    <div class="kartu lg:col-span-2">
        <div class="kartu-kepala">
            <span class="kartu-judul">Riwayat pelanggaran</span>
            <span class="text-xs teks-redup">{{ $pelanggaran->count() }} data</span>
        </div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Tingkat</th><th>Poin</th><th>Pencatat</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($pelanggaran as $p)
                        <tr class="{{ $p->status === 'dibatalkan' ? 'opacity-60' : '' }}">
                            <td data-label="Tanggal">{{ $p->tanggal?->format('d/m/Y') }}</td>
                            <td data-label="Kategori">
                                {{ $p->kategori?->nama }}
                                @if ($p->status === 'dibatalkan') <span class="lencana lencana-netral">Batal</span> @endif
                            </td>
                            <td data-label="Tingkat"><span class="lencana lencana-{{ $p->tingkat }}">{{ $p->labelTingkat() }}</span></td>
                            <td data-label="Poin"><strong>{{ $p->poin }}</strong></td>
                            <td data-label="Pencatat">{{ $p->pencatat?->name ?? '-' }}</td>
                            <td data-label="Aksi" class="tanpa-label">
                                <a href="{{ route('pelanggaran.show', $p) }}" class="btn btn-garis btn-kecil">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-6 teks-redup">Tidak ada pelanggaran pada tahun ajaran ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Surat peringatan</span></div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Level</th><th>Nomor</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($surat as $sp)
                        <tr>
                            <td data-label="Level"><span class="lencana lencana-emas">SP {{ $sp->level }}</span></td>
                            <td data-label="Nomor">{{ $sp->nomor_surat ?? '—' }}</td>
                            <td data-label="Status"><span class="lencana {{ $sp->kelasStatus() }}">{{ $sp->labelStatus() }}</span></td>
                            <td data-label="Aksi" class="tanpa-label"><a href="{{ route('sp.show', $sp) }}" class="btn btn-garis btn-kecil">Lihat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-6 teks-redup">Belum ada SP.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Arsip tahunan</span></div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir">
                <table class="tabel tabel-kartu">
                    <thead><tr><th>Tahun ajaran</th><th>Total poin</th><th>Pelanggaran</th><th>SP tertinggi</th></tr></thead>
                    <tbody>
                    @forelse ($arsip as $a)
                        <tr>
                            <td data-label="Tahun ajaran">{{ $a->tahunAjaran?->nama }}</td>
                            <td data-label="Total poin"><strong>{{ $a->total_poin }}</strong></td>
                            <td data-label="Pelanggaran">{{ $a->jumlah_pelanggaran }}</td>
                            <td data-label="SP tertinggi">{{ $a->sp_tertinggi > 0 ? 'SP '.$a->sp_tertinggi : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-6 teks-redup">Belum ada arsip tahunan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><span class="kartu-judul">Sanksi &amp; pembinaan</span></div>
        <div class="kartu-isi space-y-3">
            @forelse ($sanksi as $s)
                <div class="border border-[#f1ead9] rounded-lg p-3">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-sm">{{ $s->jenis }}</strong>
                        <span class="lencana {{ $s->status === 'berjalan' ? 'lencana-info' : 'lencana-ringan' }}">{{ $s->labelStatus() }}</span>
                    </div>
                    <div class="text-xs teks-redup mt-1">
                        {{ $s->tanggal_mulai?->format('d/m/Y') }} — {{ $s->tanggal_selesai?->format('d/m/Y') ?? 'sekarang' }}
                    </div>
                    @if ($s->deskripsi) <p class="text-sm mt-1">{{ $s->deskripsi }}</p> @endif
                </div>
            @empty
                <p class="text-sm teks-redup">Belum ada catatan pembinaan.</p>
            @endforelse
        </div>
    </div>

    @if ($u->isUstaz() || $u->isAdmin())
        <div class="kartu lg:col-span-2">
            <div class="kartu-kepala"><span class="kartu-judul">Ajukan eskalasi kasus</span></div>
            <form method="POST" action="{{ route('santri.eskalasi', $santri) }}" class="kartu-isi flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex-1 min-w-[14rem]">
                    <label class="form-label" for="alasan">Alasan eskalasi</label>
                    <input type="text" name="alasan" id="alasan" class="form-input" placeholder="Contoh: pelanggaran adab berulang di kelas" required>
                </div>
                <button class="btn btn-emas" type="submit">Ajukan eskalasi SP</button>
            </form>
        </div>
    @endif
</div>
@endsection

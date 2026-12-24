<div>
    @if ($pesan)
        <div class="notif notif-sukses">{{ $pesan }}</div>
    @endif

    <div class="kartu mb-4">
        <div class="kartu-isi grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="form-label" for="cari">Cari santri</label>
                <input id="cari" type="search" wire:model.live.debounce.400ms="cari" class="form-input" placeholder="Nama atau NIS">
            </div>
            <div>
                <label class="form-label" for="jenjang">Jenjang</label>
                <select id="jenjang" wire:model.live="jenjangId" class="form-select">
                    <option value="">Semua jenjang</option>
                    @foreach ($jenjang as $j)
                        <option value="{{ $j->id }}">{{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="tahun">Tahun ajaran</label>
                <select id="tahun" wire:model.live="tahunAjaranId" class="form-select">
                    <option value="">Semua tahun</option>
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t->id }}">{{ $t->nama }}{{ $t->aktif ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="tingkat">Tingkat</label>
                <select id="tingkat" wire:model.live="tingkat" class="form-select">
                    <option value="">Semua tingkat</option>
                    <option value="ringan">Ringan</option>
                    <option value="sedang">Sedang</option>
                    <option value="berat">Berat</option>
                </select>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala">
            <span class="kartu-judul">Daftar pelanggaran</span>
            <span class="text-xs teks-redup">{{ $daftar->total() }} data</span>
        </div>
        <div class="kartu-isi p-0">
            <div class="tabel-gulir" wire:loading.class="opacity-60">
                <table class="tabel tabel-kartu">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Santri</th>
                            <th>Kategori</th>
                            <th>Tingkat</th>
                            <th>Poin</th>
                            <th>Pencatat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($daftar as $p)
                        <tr class="{{ $p->status === 'dibatalkan' ? 'opacity-60' : '' }}">
                            <td data-label="Tanggal">{{ $p->tanggal?->format('d/m/Y') }}</td>
                            <td data-label="Santri">
                                <a href="{{ route('santri.show', $p->santri_id) }}" class="font-semibold text-[#065f46] hover:underline">{{ $p->santri?->nama }}</a>
                                <div class="text-[11px] teks-redup">{{ $p->santri?->nis }} • {{ $p->santri?->jenjang?->nama }}</div>
                            </td>
                            <td data-label="Kategori">
                                <div>{{ $p->kategori?->nama }}</div>
                                @if ($p->status === 'dibatalkan')
                                    <span class="lencana lencana-netral mt-1">Dibatalkan</span>
                                @endif
                            </td>
                            <td data-label="Tingkat"><span class="lencana lencana-{{ $p->tingkat }}">{{ $p->labelTingkat() }}</span></td>
                            <td data-label="Poin"><strong>{{ $p->poin }}</strong></td>
                            <td data-label="Pencatat">{{ $p->pencatat?->name ?? '-' }}</td>
                            <td data-label="Aksi" class="tanpa-label">
                                <div class="flex gap-1 justify-end">
                                    <a href="{{ route('pelanggaran.show', $p) }}" class="btn btn-garis btn-kecil">Detail</a>
                                    @if (auth()->user()->isAdmin() && $p->status !== 'dibatalkan')
                                        <button type="button" class="btn btn-bahaya btn-kecil"
                                                wire:click="batalkan({{ $p->id }})"
                                                wire:confirm="Batalkan pelanggaran ini? Poin santri akan dihitung ulang.">
                                            Batalkan
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-8 teks-redup">Belum ada pelanggaran yang cocok dengan filter.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($daftar->hasPages())
            <div class="px-4 py-3 border-t border-[#f1ead9]">{{ $daftar->links() }}</div>
        @endif
    </div>
</div>

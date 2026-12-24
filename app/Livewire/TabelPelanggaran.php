<?php

namespace App\Livewire;

use App\Models\Jenjang;
use App\Models\Pelanggaran;
use App\Models\TahunAjaran;
use App\Services\PelanggaranService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TabelPelanggaran extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $cari = '';

    #[Url(history: true)]
    public ?int $jenjangId = null;

    #[Url(history: true)]
    public ?int $tahunAjaranId = null;

    #[Url(history: true)]
    public string $tingkat = '';

    public string $pesan = '';

    public function mount(): void
    {
        $this->tahunAjaranId ??= TahunAjaran::aktif()?->id;
    }

    public function updated(string $properti): void
    {
        if (in_array($properti, ['cari', 'jenjangId', 'tahunAjaranId', 'tingkat'], true)) {
            $this->resetPage();
        }
    }

    public function batalkan(int $id, PelanggaranService $service): void
    {
        $pelanggaran = Pelanggaran::findOrFail($id);
        Gate::authorize('delete', $pelanggaran);

        $service->batalkan($pelanggaran, auth()->user(), 'Dibatalkan dari tabel pelanggaran.');
        $this->pesan = 'Pelanggaran dibatalkan dan poin santri dihitung ulang.';
    }

    public function render()
    {
        $daftar = Pelanggaran::query()
            ->with(['santri.jenjang', 'kategori', 'tahunAjaran', 'pencatat'])
            ->when($this->cari !== '', function ($q) {
                $cari = '%'.$this->cari.'%';
                $q->whereHas('santri', fn ($s) => $s->where('nama', 'like', $cari)->orWhere('nis', 'like', $cari));
            })
            ->when($this->jenjangId, fn ($q) => $q->whereHas('santri', fn ($s) => $s->where('jenjang_id', $this->jenjangId)))
            ->when($this->tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $this->tahunAjaranId))
            ->when($this->tingkat !== '', fn ($q) => $q->where('tingkat', $this->tingkat))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.tabel-pelanggaran', [
            'daftar' => $daftar,
            'jenjang' => Jenjang::orderBy('urutan')->get(),
            'daftarTahun' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
        ]);
    }
}

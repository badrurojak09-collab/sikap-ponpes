<?php

namespace App\Jobs;

use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\ResetTahunanService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Job antrean (koneksi database) untuk menutup tahun ajaran:
 * arsip poin & SP disimpan, poin tahun berjalan di-reset.
 */
class ArsipTahunanJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(
        public int $tahunAjaranId,
        public ?int $userId = null,
    ) {}

    public function handle(ResetTahunanService $reset): void
    {
        $tahunAjaran = TahunAjaran::find($this->tahunAjaranId);

        if (! $tahunAjaran) {
            return;
        }

        $hasil = $reset->tutup($tahunAjaran, $this->userId ? User::find($this->userId) : null);

        Log::info('Arsip tahunan selesai.', [
            'tahun_ajaran' => $tahunAjaran->nama,
            'jumlah_arsip' => $hasil['jumlah_arsip'],
            'tahun_berikutnya' => $hasil['tahun_berikutnya'],
        ]);
    }
}

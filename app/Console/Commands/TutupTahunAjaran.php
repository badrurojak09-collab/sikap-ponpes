<?php

namespace App\Console\Commands;

use App\Jobs\ArsipTahunanJob;
use App\Models\TahunAjaran;
use App\Services\ResetTahunanService;
use Illuminate\Console\Command;

class TutupTahunAjaran extends Command
{
    protected $signature = 'tahun-ajaran:tutup {tahun_ajaran? : Nama tahun ajaran, misal 2026/2027} {--queue : Jalankan lewat antrean database}';

    protected $description = 'Tutup tahun ajaran: arsipkan poin dan SP, lalu reset poin tahun berjalan';

    public function handle(ResetTahunanService $reset): int
    {
        $nama = $this->argument('tahun_ajaran');
        $tahunAjaran = $nama
            ? TahunAjaran::where('nama', $nama)->first()
            : TahunAjaran::aktif();

        if (! $tahunAjaran) {
            $this->error('Tahun ajaran tidak ditemukan.');

            return self::FAILURE;
        }

        if ($this->option('queue')) {
            ArsipTahunanJob::dispatch($tahunAjaran->id, null);
            $this->info("Job arsip tahunan untuk {$tahunAjaran->nama} sudah dimasukkan ke antrean.");

            return self::SUCCESS;
        }

        $hasil = $reset->tutup($tahunAjaran);
        $this->info("Tahun ajaran {$tahunAjaran->nama} ditutup. {$hasil['jumlah_arsip']} arsip santri dibuat.");
        $this->line('Tahun ajaran aktif sekarang: '.($hasil['tahun_berikutnya'] ?? '-'));

        return self::SUCCESS;
    }
}

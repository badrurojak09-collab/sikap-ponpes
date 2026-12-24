<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori_pelanggaran')->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->date('tanggal')->index();
            // Snapshot tingkat & poin: bobot kategori bisa berubah di kemudian hari.
            $table->enum('tingkat', ['ringan', 'sedang', 'berat'])->index();
            $table->unsignedSmallInteger('poin');
            $table->text('catatan')->nullable();
            $table->string('bukti_path')->nullable();
            $table->enum('status', ['tercatat', 'diverifikasi', 'dibatalkan'])->default('tercatat')->index();
            $table->timestamps();

            $table->index(['santri_id', 'tahun_ajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggaran');
    }
};

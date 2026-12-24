<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_peringatan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat', 100)->nullable()->unique();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->unsignedTinyInteger('level')->index(); // 1 = SP1, 2 = SP2, 3 = SP3
            $table->enum('status', ['draft', 'menunggu_keamanan', 'menunggu_pengasuh', 'terbit', 'ditolak', 'dibatalkan'])
                ->default('draft')
                ->index();

            $table->integer('poin_pemicu')->default(0);
            $table->integer('poin_tahun_ini')->default(0);
            $table->integer('poin_akumulasi')->default(0);

            $table->text('alasan')->nullable();      // alasan rekomendasi / eskalasi
            $table->text('catatan_keamanan')->nullable();
            $table->text('catatan_pengasuh')->nullable();
            $table->text('catatan_penolakan')->nullable();

            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('diajukan_pada')->nullable();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->timestamps();

            $table->index(['santri_id', 'status']);
            $table->index(['tahun_ajaran_id', 'status']);
        });

        Schema::create('sp_persetujuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_peringatan_id')->constrained('surat_peringatan')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('aksi', ['diajukan', 'eskalasi', 'verifikasi', 'approval', 'penolakan', 'pembatalan']);
            $table->string('dari_status', 30)->nullable();
            $table->string('ke_status', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sanksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('surat_peringatan_id')->nullable()->constrained('surat_peringatan')->nullOnDelete();
            $table->string('jenis', 120);
            $table->text('deskripsi')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->enum('status', ['berjalan', 'selesai'])->default('berjalan')->index();
            $table->foreignId('pembina_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanksi');
        Schema::dropIfExists('sp_persetujuan');
        Schema::dropIfExists('surat_peringatan');
    }
};

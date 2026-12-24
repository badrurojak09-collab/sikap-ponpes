<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80)->unique();
            $table->string('kode', 20)->unique();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 20)->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('aktif')->default(false)->index();
            $table->timestamp('ditutup_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('kategori_pelanggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->enum('tingkat', ['ringan', 'sedang', 'berat'])->index();
            $table->unsignedSmallInteger('poin')->default(5);
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->text('nilai')->nullable();
            $table->string('label', 150)->nullable();
            $table->string('grup', 50)->default('umum');
            $table->timestamps();
        });

        Schema::create('template_surat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->text('kop');
            $table->longText('isi');
            $table->text('catatan_kaki')->nullable();
            $table->string('nama_keamanan', 120)->nullable();
            $table->string('jabatan_keamanan', 120)->nullable();
            $table->string('nama_pengasuh', 120)->nullable();
            $table->string('jabatan_pengasuh', 120)->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_surat');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('kategori_pelanggaran');
        Schema::dropIfExists('tahun_ajaran');
        Schema::dropIfExists('jenjang');
    }
};

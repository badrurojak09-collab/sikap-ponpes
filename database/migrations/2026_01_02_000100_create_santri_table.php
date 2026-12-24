<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('santri', function (Blueprint $table) {
            $table->id();
            $table->string('nis', 30)->unique();
            $table->string('nama', 150);
            $table->foreignId('jenjang_id')->constrained('jenjang')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun_masuk');
            $table->enum('status', ['aktif', 'lulus', 'keluar'])->default('aktif');
            $table->string('kamar', 60)->nullable();
            $table->string('asrama', 80)->nullable();

            // Data wali opsional. Wali hanya terhubung jika akun wali tersedia.
            $table->string('nama_wali', 150)->nullable();
            $table->string('telepon_wali', 30)->nullable();
            $table->foreignId('wali_user_id')->nullable()->constrained('users')->nullOnDelete();

            // Ustaz pembimbing (untuk pembatasan akses ustaz).
            $table->foreignId('pembimbing_id')->nullable()->constrained('users')->nullOnDelete();

            // Cache dua lapis metrik: tahun berjalan (bisa di-reset) & akumulasi mondok.
            $table->integer('poin_tahun_ini')->default(0);
            $table->integer('poin_akumulasi')->default(0);
            $table->unsignedTinyInteger('sp_level_aktif')->default(0);

            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['jenjang_id', 'status']);
            $table->index('pembimbing_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('santri');
    }
};

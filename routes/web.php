<?php

use App\Http\Controllers\AnalitikController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PelanggaranController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\SanksiController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\SuratPeringatanController;
use App\Http\Controllers\WaliController;
use Illuminate\Support\Facades\Route;

$staf = 'admin,keamanan,ustaz,pengasuh';

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

Route::middleware('auth')->group(function () use ($staf) {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /* ----------------------------- Wali santri ------------------------------ */
    Route::middleware(['role:wali_santri', 'wali.aktif'])->prefix('wali')->name('wali.')->group(function () {
        Route::get('/', [WaliController::class, 'index'])->name('dashboard');
        Route::get('/santri/{santri}', [WaliController::class, 'show'])->name('santri');
    });

    /* -------------------------------- Analitik ------------------------------ */
    Route::get('/analitik', [AnalitikController::class, 'index'])
        ->middleware('role:admin,keamanan,pengasuh,pemilik')
        ->name('analitik');

    /* ------------------------------- Pelanggaran ---------------------------- */
    Route::middleware("role:{$staf}")->group(function () {
        Route::get('/pelanggaran', [PelanggaranController::class, 'index'])->name('pelanggaran.index');
        Route::get('/pelanggaran/{pelanggaran}', [PelanggaranController::class, 'show'])->whereNumber('pelanggaran')->name('pelanggaran.show');
    });

    Route::middleware('role:admin,keamanan,ustaz')->group(function () {
        Route::get('/pelanggaran/tambah', [PelanggaranController::class, 'create'])->name('pelanggaran.create');
        Route::post('/pelanggaran', [PelanggaranController::class, 'store'])->name('pelanggaran.store');
    });

    Route::patch('/pelanggaran/{pelanggaran}/poin', [PelanggaranController::class, 'ubahPoin'])
        ->middleware('role:admin')
        ->name('pelanggaran.poin');

    Route::delete('/pelanggaran/{pelanggaran}', [PelanggaranController::class, 'batalkan'])
        ->middleware('role:admin')
        ->name('pelanggaran.batalkan');

    /* --------------------------------- Santri ------------------------------- */
    Route::middleware("role:{$staf}")->group(function () {
        Route::get('/santri', [SantriController::class, 'index'])->name('santri.index');
        Route::get('/santri/{santri}', [SantriController::class, 'show'])->whereNumber('santri')->name('santri.show');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/santri/tambah', [SantriController::class, 'create'])->name('santri.create');
        Route::post('/santri', [SantriController::class, 'store'])->name('santri.store');
        Route::get('/santri/{santri}/ubah', [SantriController::class, 'edit'])->name('santri.edit');
        Route::put('/santri/{santri}', [SantriController::class, 'update'])->name('santri.update');
        Route::delete('/santri/{santri}', [SantriController::class, 'destroy'])->name('santri.destroy');
    });

    Route::post('/santri/{santri}/eskalasi', [SuratPeringatanController::class, 'eskalasi'])
        ->middleware('role:admin,ustaz')
        ->name('santri.eskalasi');

    Route::post('/santri/{santri}/rekomendasi-sp', [SuratPeringatanController::class, 'prosesRekomendasi'])
        ->middleware('role:admin,keamanan,pengasuh')
        ->name('sp.rekomendasi');

    /* ----------------------------- Surat Peringatan ------------------------- */
    Route::get('/sp', [SuratPeringatanController::class, 'index'])
        ->middleware("role:{$staf},pemilik")
        ->name('sp.index');

    Route::get('/sp/{sp}', [SuratPeringatanController::class, 'show'])->whereNumber('sp')
        ->middleware("role:{$staf},pemilik,wali_santri")
        ->name('sp.show');

    Route::get('/sp/{sp}/cetak', [SuratPeringatanController::class, 'cetak'])
        ->middleware("role:{$staf},pemilik,wali_santri")
        ->name('sp.cetak');

    Route::get('/sp/{sp}/pdf', [SuratPeringatanController::class, 'pdf'])
        ->middleware("role:{$staf},pemilik,wali_santri")
        ->name('sp.pdf');

    Route::post('/sp/{sp}/ajukan', [SuratPeringatanController::class, 'ajukan'])
        ->middleware('role:admin,keamanan,ustaz')
        ->name('sp.ajukan');

    Route::post('/sp/{sp}/verifikasi', [SuratPeringatanController::class, 'verifikasi'])
        ->middleware('role:keamanan')
        ->name('sp.verifikasi');

    Route::post('/sp/{sp}/setujui', [SuratPeringatanController::class, 'setujui'])
        ->middleware('role:pengasuh')
        ->name('sp.setujui');

    Route::post('/sp/{sp}/tolak', [SuratPeringatanController::class, 'tolak'])
        ->middleware('role:keamanan,pengasuh')
        ->name('sp.tolak');

    Route::post('/sp/{sp}/batalkan', [SuratPeringatanController::class, 'batalkan'])
        ->middleware('role:admin')
        ->name('sp.batalkan');

    /* --------------------------------- Sanksi ------------------------------- */
    Route::middleware('role:admin,keamanan,pengasuh')->group(function () {
        Route::get('/sanksi', [SanksiController::class, 'index'])->name('sanksi.index');
    });

    Route::middleware('role:admin,keamanan')->group(function () {
        Route::post('/sanksi', [SanksiController::class, 'store'])->name('sanksi.store');
        Route::put('/sanksi/{sanksi}', [SanksiController::class, 'update'])->name('sanksi.update');
        Route::post('/sanksi/{sanksi}/selesai', [SanksiController::class, 'selesai'])->name('sanksi.selesai');
        Route::delete('/sanksi/{sanksi}', [SanksiController::class, 'destroy'])->name('sanksi.destroy');
    });

    /* ------------------------------ Ekspor data ----------------------------- */
    Route::middleware("role:{$staf}")->prefix('ekspor')->name('ekspor.')->group(function () {
        Route::get('/pelanggaran/{format}', [ExportController::class, 'pelanggaran'])->name('pelanggaran');
        Route::get('/santri/{format}', [ExportController::class, 'santri'])->name('santri');
        Route::get('/surat/{format}', [ExportController::class, 'surat'])->name('surat');
    });

    /* -------------------------------- Master -------------------------------- */
    Route::middleware('role:admin')->prefix('master')->name('master.')->group(function () {
        Route::get('/jenjang', [MasterController::class, 'jenjang'])->name('jenjang');
        Route::post('/jenjang', [MasterController::class, 'simpanJenjang'])->name('jenjang.simpan');
        Route::put('/jenjang/{jenjang}', [MasterController::class, 'simpanJenjang'])->name('jenjang.ubah');
        Route::delete('/jenjang/{jenjang}', [MasterController::class, 'hapusJenjang'])->name('jenjang.hapus');

        Route::get('/tahun-ajaran', [MasterController::class, 'tahunAjaran'])->name('tahun-ajaran');
        Route::post('/tahun-ajaran', [MasterController::class, 'simpanTahunAjaran'])->name('tahun-ajaran.simpan');
        Route::put('/tahun-ajaran/{tahun_ajaran}', [MasterController::class, 'simpanTahunAjaran'])->name('tahun-ajaran.ubah');
        Route::delete('/tahun-ajaran/{tahun_ajaran}', [MasterController::class, 'hapusTahunAjaran'])->name('tahun-ajaran.hapus');
        Route::post('/tahun-ajaran/{tahun_ajaran}/aktifkan', [MasterController::class, 'aktifkanTahunAjaran'])->name('tahun-ajaran.aktifkan');
        Route::post('/tahun-ajaran/{tahun_ajaran}/tutup', [MasterController::class, 'tutupTahunAjaran'])->name('tahun-ajaran.tutup');

        Route::get('/kategori', [MasterController::class, 'kategori'])->name('kategori');
        Route::post('/kategori', [MasterController::class, 'simpanKategori'])->name('kategori.simpan');
        Route::put('/kategori/{kategori}', [MasterController::class, 'simpanKategori'])->name('kategori.ubah');
        Route::delete('/kategori/{kategori}', [MasterController::class, 'hapusKategori'])->name('kategori.hapus');

        Route::get('/template-surat', [MasterController::class, 'template'])->name('template');
        Route::post('/template-surat', [MasterController::class, 'simpanTemplate'])->name('template.simpan');
        Route::put('/template-surat/{template}', [MasterController::class, 'simpanTemplate'])->name('template.ubah');

        Route::get('/pengaturan', [MasterController::class, 'pengaturan'])->name('pengaturan');
        Route::put('/pengaturan', [MasterController::class, 'simpanPengaturan'])->name('pengaturan.simpan');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('pengguna', PenggunaController::class)
            ->except(['show'])
            ->parameters(['pengguna' => 'pengguna']);

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    });
});

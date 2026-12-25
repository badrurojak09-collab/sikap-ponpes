# SIKAP Ponpes — Sistem Kedisiplinan Pondok Pesantren

Aplikasi web untuk mencatat pelanggaran santri, menghitung poin kedisiplinan, menerbitkan Surat Peringatan (SP) berjenjang, dan mengarsipkan data setiap pergantian tahun ajaran.

Dibangun dengan **Laravel 13**, **Livewire 3**, **Tailwind CSS 4 (Vite)**, dan **MySQL**. Tampilan memakai nuansa hijau zamrud dengan aksen emas, tanpa CDN sama sekali.

---

## Daftar isi

1. [Fitur utama](#fitur-utama)
2. [Peran dan hak akses](#peran-dan-hak-akses)
3. [Alur poin dan Surat Peringatan](#alur-poin-dan-surat-peringatan)
4. [Dua lapisan metrik](#dua-lapisan-metrik)
5. [Reset tahunan dan arsip](#reset-tahunan-dan-arsip)
6. [Fitur wali santri (opsional)](#fitur-wali-santri-opsional)
7. [Akun demo](#akun-demo)
8. [Cara menjalankan lokal](#cara-menjalankan-lokal)
9. [Pengujian](#pengujian)
10. [Struktur folder](#struktur-folder)
11. [Catatan deploy shared hosting](#catatan-deploy-shared-hosting)
12. [Catatan teknis dan keputusan](#catatan-teknis-dan-keputusan)

---

## Fitur utama

- **Autentikasi sendiri** (login email + kata sandi, tanpa starter kit) dengan pembatasan percobaan login.
- **RBAC 6 peran** memakai middleware peran, Policy, dan Gate.
- **Master data**: klaster jenjang, tahun ajaran, kategori pelanggaran beserta bobot poin, ambang batas SP, template surat SP, dan akun pengguna.
- **Input pelanggaran** dengan tanggal, kategori, catatan, dan bukti foto (opsional).
- **Perhitungan poin otomatis** dengan dua lapisan metrik (tahun berjalan dan akumulasi mondok).
- **Rekomendasi SP otomatis** saat poin melewati ambang (default SP1 = 30, SP2 = 60, SP3 = 100). Rekomendasi selalu memakai level tertinggi yang dicapai poin: satu pelanggaran yang langsung melewati ambang SP3 menghasilkan rekomendasi SP3, bukan SP1. Admin, Keamanan, dan Pengasuh dapat memproses rekomendasi menjadi draf SP dari halaman santri atau detail pelanggaran.
- **Approval berjenjang**: Keamanan memverifikasi, lalu Pengasuh menyetujui. SP baru terbit setelah dua tahap ini.
- **Eskalasi kasus oleh ustaz** untuk santri bimbingannya.
- **Surat SP**: nomor otomatis berurutan per tahun ajaran, variabel dinamis, pratinjau cetak browser, dan unduh PDF (Dompdf). Tampilan cetak dan PDF identik.
- **Dashboard dan analitik**: KPI, komposisi ringan/sedang/berat, tren per jenjang, kategori tersering, daftar santri mendekati ambang SP, ringkasan SP aktif.
- **Grafik lokal** berbasis SVG/JS yang dibundel Vite, tanpa CDN.
- **Sanksi dan pembinaan**: status berjalan/selesai dan kaitan ke SP.
- **Audit log** untuk perubahan data penting (pelanggaran, poin, SP, master data, akun, penutupan tahun).
- **Ekspor** CSV dan XLSX untuk data pelanggaran, data santri, dan rekap SP.
- **Reset tahunan + arsip** secara manual dari halaman master atau perintah artisan, tanpa antrean job.

---

## Peran dan hak akses

| Peran | Kode | Hak akses |
| --- | --- | --- |
| Administrator | `admin` | Semua master data, santri, kategori poin, ambang SP, template surat, akun pengguna, pengaturan fitur, audit log, override poin, pembatalan pelanggaran, penutupan tahun ajaran |
| Keamanan / Kedisiplinan | `keamanan` | Input pelanggaran, verifikasi awal SP, tolak SP pada tahapnya, kelola sanksi/pembinaan, cetak/unduh surat SP |
| Ustaz / Musyrif | `ustaz` | Input catatan pelanggaran, lihat riwayat dan data santri bimbingannya, ajukan eskalasi kasus. Tidak bisa verifikasi/approve SP, tidak bisa menghapus pelanggaran, tidak bisa membuka audit log |
| Pengasuh | `pengasuh` | Review dan approval final SP 1/2/3, analitik seluruh jenjang, lihat catatan pembinaan |
| Pemilik Yayasan / Ketua | `pemilik` | Read-only: executive dashboard, analitik, daftar SP. Tanpa menu input, ubah, atau hapus |
| Wali santri | `wali_santri` | Hanya jika fitur wali aktif. Melihat pelanggaran dan SP terbit anaknya sendiri (read-only) |

Aturan penting:

- Ustaz hanya melihat santri dengan `pembimbing_id` dirinya (atau yang belum punya pembimbing).
- Wali hanya melihat santri yang terhubung melalui `wali_user_id`.
- Wali tidak bisa membuka SP yang belum berstatus `terbit`.

---

## Alur poin dan Surat Peringatan

1. Keamanan atau ustaz mencatat pelanggaran. Bobot poin diambil dari kategori **saat pencatatan** (snapshot), sehingga perubahan bobot tidak mengubah data lama.
2. `PelanggaranService` membungkus pencatatan, sinkronisasi poin santri, dan pembuatan rekomendasi SP dalam **satu transaksi database**.
3. Sistem menghitung level SP dari total poin tahun berjalan (level tertinggi yang tercapai). Bila belum ada SP terbit pada level itu, sistem membuat **draft SP** pada level tersebut. Draf yang belum diajukan akan dinaikkan ke level tertinggi, bukan digandakan, sehingga satu pelanggaran besar langsung menghasilkan draf SP3.
4. Rekomendasi SP tampil di halaman santri dan detail pelanggaran. Admin, Keamanan, dan Pengasuh dapat menekan tombol proses untuk membuat draf SP, lalu melanjutkan alur persetujuan.
5. Draft diajukan (oleh ustaz/keamanan/admin) menjadi `menunggu_keamanan`.
6. Keamanan memverifikasi: `menunggu_pengasuh`.
7. Pengasuh menyetujui: `terbit`, nomor surat dibuat, `sp_level_aktif` santri diperbarui.
8. Setiap tahap dicatat di `sp_persetujuan` (jejak approval) dan `audit_logs`.

Status SP: `draft`, `menunggu_keamanan`, `menunggu_pengasuh`, `terbit`, `ditolak`, `dibatalkan`.

---

## Dua lapisan metrik

| Metrik | Sumber | Perilaku saat tahun ajaran ditutup |
| --- | --- | --- |
| Poin tahun berjalan (`poin_tahun_ini`) | Pelanggaran pada tahun ajaran aktif | Direset menjadi 0 |
| Level SP aktif (`sp_level_aktif`) | Level SP tertinggi yang berstatus terbit | Direset menjadi 0 |
| Akumulasi mondok (`poin_akumulasi`) | Seluruh pelanggaran semua tahun ajaran | Tetap |

Arsip tahun sebelumnya disimpan di tabel `arsip_tahunan` (total poin, jumlah pelanggaran, jumlah SP, SP tertinggi, ringkasan JSON) dan tetap bisa dilihat dari halaman detail santri.

---

## Reset tahunan dan arsip

Penutupan tahun ajaran berjalan manual dan langsung, tanpa antrean job:

1. Dari menu *Master Data → Tahun Ajaran → Tutup tahun ajaran* (admin, wajib centang konfirmasi).
2. Atau lewat perintah artisan:

```bash
php artisan tahun-ajaran:tutup "2026/2027"
php artisan tahun-ajaran:tutup               # memakai tahun ajaran aktif
```

`ResetTahunanService::tutup()` melakukan semuanya dalam satu transaksi: membuat arsip, mereset poin tahun berjalan, menandai tahun ditutup, dan mengaktifkan tahun ajaran berikutnya.

---

## Fitur wali santri (opsional)

Diatur di *Master Data → Pengaturan Sistem*:

- **Aktifkan fitur wali santri**: aktif secara default. Bila dimatikan, halaman wali mengembalikan 403.
- **Wajibkan data wali saat input santri**: mati secara default, sehingga data wali boleh kosong saat input santri. Bila dinyalakan, nama dan telepon wali wajib diisi.

Santri hanya terhubung ke akun wali bila admin memilih akun wali pada form santri.

---

## Akun demo

Semua akun memakai kata sandi **`Ponpes123!`** (hasil seeder).

| Peran | Email |
| --- | --- |
| Admin | `admin@ponpes.test` |
| Keamanan | `keamanan@ponpes.test` |
| Ustaz | `ustaz@ponpes.test` |
| Ustaz 2 | `ustaz2@ponpes.test` |
| Pengasuh | `pengasuh@ponpes.test` |
| Pemilik | `pemilik@ponpes.test` |
| Wali santri | `wali@ponpes.test` |
| Wali santri 2 | `wali2@ponpes.test` |

Data seeder mencakup 3 klaster jenjang (SMP, SMA/MA/SMK, Perguruan Tinggi), 24 santri (sebagian dengan data wali, sebagian tanpa), sekitar 150 pelanggaran ringan/sedang/berat, antrean SP di semua tahap, 14 kategori pelanggaran dengan bobot, ambang SP 30/60/100, template surat default, sanksi, dan arsip tahun ajaran sebelumnya.

---

## Cara menjalankan lokal

Prasyarat: PHP 8.3+, Composer, Node.js 20+, dan MySQL 8 (atau SQLite untuk pengembangan cepat).

```bash
# 1. Dependensi
composer install
npm install

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate

# 3. Siapkan database MySQL
mysql -u root -p -e "CREATE DATABASE sikap_ponpes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env

# 4. Migrasi + data demo
php artisan migrate --seed

# 5. Aset (hanya bila mengubah tema; aset hasil build sudah di-commit)
RAYON_NUM_THREADS=1 npm run build

# 6. Jalankan
php artisan serve           # atau: php artisan dev
```

Untuk pengembangan cepat dengan SQLite, isi `.env` dengan `DB_CONNECTION=sqlite` dan `DB_DATABASE=/path/absolut/database/database.sqlite`, lalu jalankan `php artisan migrate --seed`.

---

## Pengujian

```bash
php artisan test
```

- 54 feature test lulus (197 assertion).
- Basis data test memakai **SQLite in-memory** (`phpunit.xml`), terpisah dari MySQL produksi.
- Cakupan: login dan pembatasan akun, RBAC tiap peran, perhitungan poin dua lapisan, ambang SP, draft SP otomatis, approval berjenjang, penolakan, eskalasi ustaz, nomor surat berurutan, reset tahunan + arsip, rekomendasi SP3 untuk lonjakan poin, proses rekomendasi menjadi draf, toggle fitur wali, render dan PDF surat SP, audit log, ekspor CSV/XLSX (dibaca ulang dengan PhpSpreadsheet).

---

## Struktur folder

```
app/
├── Console/Commands/TutupTahunAjaran.php    # perintah artisan penutupan tahun
├── Http/
│   ├── Controllers/                         # auth, dashboard, pelanggaran, SP, santri,
│   │                                        # sanksi, analitik, ekspor, audit, master
│   ├── Middleware/EnsureRole.php            # pembatas peran
│   ├── Middleware/EnsureFiturWaliAktif.php  # toggle fitur wali
│   └── Requests/                            # validasi form
├── Livewire/TabelPelanggaran.php            # tabel pelanggaran dengan filter langsung
├── Models/                                  # Santri, Pelanggaran, SuratPeringatan, dll.
├── Policies/                                # otorisasi per model
└── Services/
    ├── AuditService.php                     # pencatat audit log
    ├── PoinService.php                      # kalkulasi poin & ambang SP
    ├── PelanggaranService.php               # transaksi pencatatan pelanggaran
    ├── SuratPeringatanService.php           # alur approval & nomor surat
    ├── ResetTahunanService.php              # arsip + reset tahunan
    ├── SuratRenderer.php                    # variabel dinamis surat SP
    └── ExportService.php                    # CSV & XLSX

database/
├── migrations/                              # skema dengan FK, index, enum
└── seeders/DatabaseSeeder.php               # data demo realistis

resources/
├── css/app.css                              # tema emerald/emas, tabel-kartu, mode cetak
├── js/app.js                                # drawer sidebar, konfirmasi, notifikasi
├── js/charts.js                             # grafik donat & garis berbasis SVG
└── views/
    ├── layouts/                             # layout aplikasi + sidebar
    ├── livewire/tabel-pelanggaran.blade.php
    ├── sp/surat.blade.php                   # satu view untuk cetak browser & PDF
    └── ...                                  # dashboard, santri, pelanggaran, master, dll.

public/build/                                # hasil `npm run build` (di-commit)
tests/Feature/                               # 54 feature test
```

---

## Catatan deploy shared hosting

1. **PHP 8.5** dengan ekstensi: `pdo_mysql`, `mbstring`, `dom`/`xml`, `zip`, `gd`, `fileinfo`, `openssl`, `bcmath`. Ekstensi `zip`, `gd`, `dom`, `xml`, dan `mbstring` wajib karena ekspor XLSX memakai PhpSpreadsheet.
2. **MySQL 8** — buat database dan user, lalu isi `.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.sch.id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_user
DB_PASSWORD=sandi_kuat

SESSION_DRIVER=database
QUEUE_CONNECTION=sync
CACHE_STORE=database
```

3. **Aset sudah di-commit** di `public/build`, jadi `npm run build` tidak perlu dijalankan di server. Jalankan `npm install` hanya bila mengubah tema.
4. Unggah proyek, arahkan document root ke folder `public`, lalu:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --force        # hanya untuk instalasi baru
php artisan storage:link           # agar bukti foto bisa tampil
php artisan optimize
```

5. Jika document root tidak bisa diarahkan ke `public`, tambahkan `.htaccess` di root yang mengarahkan ke `public/`.
6. Folder `storage` dan `bootstrap/cache` harus bisa ditulis (biasanya `775`).

---

## Catatan teknis dan keputusan

- **PHP 8.5**: dependensi dikunci dengan `php: ^8.3`, sehingga tetap jalan di PHP 8.3 ke atas. Ekspor XLSX memakai `phpoffice/phpspreadsheet` ^5.13 (header tebal berwarna, baris beku, filter otomatis, lebar kolom). Paket ini memerlukan `ext-zip`, `ext-gd`, `ext-dom`, `ext-xml`, dan `ext-mbstring`.
- **Queue** memakai koneksi `sync` secara bawaan; penutupan tahun ajaran tidak memakai antrean, tanpa Redis/Horizon.
- **Audit log** tidak punya route ubah/hapus. Uji otomatis memastikan metode `PUT`/`DELETE` ditolak.
- **Nomor surat** dibuat berurutan per tahun ajaran dengan pengecekan bentrok nomor. Format dapat diubah di Pengaturan, token yang didukung: `{level}`, `{urut}`, `{tahun}`, `{tahun_ajaran}`, dan `{pondok}`. Token `{pondok}` diambil dari pengaturan nama pondok (contoh "Pondok Pesantren Al-Hikmah" menjadi `ALHIKMAH`), jadi nama pondok tidak ditulis langsung di kode atau template.
- **Surat SP**: satu view (`resources/views/sp/surat.blade.php`) dipakai untuk cetak browser dan PDF, sehingga hasilnya sama. Nilai variabel di-escape agar aman.
- **Reset tahunan** membungkus seluruh proses dalam transaksi database.
- **Seeder** memakai `mt_srand` agar data demo konsisten.

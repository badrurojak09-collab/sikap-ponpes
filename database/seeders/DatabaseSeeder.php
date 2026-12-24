<?php

namespace Database\Seeders;

use App\Models\ArsipTahunan;
use App\Models\Jenjang;
use App\Models\KategoriPelanggaran;
use App\Models\Pelanggaran;
use App\Models\Pengaturan;
use App\Models\Sanksi;
use App\Models\Santri;
use App\Models\SuratPeringatan;
use App\Models\TahunAjaran;
use App\Models\TemplateSurat;
use App\Models\User;
use App\Services\PoinService;
use App\Services\ResetTahunanService;
use App\Services\SuratPeringatanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    private const SANDI = 'Ponpes123!';

    private int $urutanPelanggaran = 0;

    public function run(): void
    {
        mt_srand(20260701);

        $users = $this->seedPengguna();
        $jenjang = $this->seedJenjang();
        [$tahunLalu, $tahunIni] = $this->seedTahunAjaran();
        $kategori = $this->seedKategori();
        $this->seedPengaturan();
        $template = $this->seedTemplate();

        $santri = $this->seedSantri($jenjang, $users);

        $poin = app(PoinService::class);
        $spService = app(SuratPeringatanService::class);
        $reset = app(ResetTahunanService::class);

        // 1) Tahun ajaran lalu: catat pelanggaran, terbitkan SP.
        foreach ($santri as $s) {
            $this->catatPelanggaran($s, $tahunLalu, $kategori, $users, 2, 6);
            $s->refresh();
            $spService->buatRekomendasi($s, $users['keamanan'], 'Rekomendasi otomatis tahun ajaran lalu.');
            if ($sp = $s->suratPeringatan()->latest('id')->first()) {
                if ($sp->status === 'draft') {
                    $spService->ajukan($sp, $users['ustaz'], 'Usulan ustaz pembimbing.');
                    $spService->verifikasi($sp->fresh(), $users['keamanan'], 'Data pelanggaran lengkap.');
                    $spService->setujui($sp->fresh(), $users['pengasuh'], 'Disetujui untuk pembinaan.');
                }
            }
        }

        // 2) Tutup tahun lalu: arsip + reset poin tahun berjalan.
        $reset->tutup($tahunLalu, $users['admin']);

        // 3) Tahun berjalan: catat pelanggaran baru.
        foreach ($santri as $s) {
            $this->catatPelanggaran($s, $tahunIni, $kategori, $users, 1, 5);
            $s->refresh();
            $poin->sinkronSantri($s, $tahunIni);
        }

        // 4) Antrean approval: draft, menunggu Keamanan, menunggu Pengasuh, dan terbit.
        $this->seedAntreanApproval($users, $spService);

        // 5) Sanksi / pembinaan untuk sebagian santri ber-SP.
        $this->seedSanksi($users);

        $this->command?->info('Seed selesai. Akun demo: admin@ponpes.test / '.self::SANDI);
        $this->command?->info('Total santri: '.Santri::count().' • pelanggaran: '.Pelanggaran::count()
            .' • SP: '.SuratPeringatan::count().' • arsip: '.ArsipTahunan::count());
    }

    private function seedPengguna(): array
    {
        $data = [
            'admin' => ['Admin Pondok', 'admin@ponpes.test', User::ROLE_ADMIN],
            'keamanan' => ['Ust. Ahmad Fauzi', 'keamanan@ponpes.test', User::ROLE_KEAMANAN],
            'ustaz' => ['Ust. Hasan Basri', 'ustaz@ponpes.test', User::ROLE_USTAZ],
            'ustaz2' => ['Ust. Ridwan Kamil', 'ustaz2@ponpes.test', User::ROLE_USTAZ],
            'pengasuh' => ['KH. Abdul Rahman', 'pengasuh@ponpes.test', User::ROLE_PENGASUH],
            'pemilik' => ['H. Muhammad Yusuf', 'pemilik@ponpes.test', User::ROLE_PEMILIK],
            'wali' => ['Bapak Suryadi', 'wali@ponpes.test', User::ROLE_WALI],
            'wali2' => ['Ibu Nur Aisyah', 'wali2@ponpes.test', User::ROLE_WALI],
        ];

        $users = [];

        foreach ($data as $kunci => [$nama, $email, $role]) {
            $users[$kunci] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $nama,
                    'password' => Hash::make(self::SANDI),
                    'role' => $role,
                    'aktif' => true,
                    'telepon' => '0812'.str_pad((string) mt_rand(1000000, 9999999), 7, '0'),
                ]
            );
        }

        return $users;
    }

    private function seedJenjang(): array
    {
        $data = [
            ['SMP', 'SMP', 1],
            ['SMA/MA/SMK', 'SMA', 2],
            ['Perguruan Tinggi', 'PT', 3],
        ];

        $hasil = [];
        foreach ($data as [$nama, $kode, $urutan]) {
            $hasil[$kode] = Jenjang::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'urutan' => $urutan, 'aktif' => true]
            );
        }

        return $hasil;
    }

    private function seedTahunAjaran(): array
    {
        $lalu = TahunAjaran::updateOrCreate(
            ['nama' => '2025/2026'],
            [
                'tanggal_mulai' => '2025-07-01',
                'tanggal_selesai' => '2026-06-30',
                'aktif' => true,
            ]
        );

        $ini = TahunAjaran::updateOrCreate(
            ['nama' => '2026/2027'],
            [
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2027-06-30',
                'aktif' => false,
            ]
        );

        return [$lalu, $ini];
    }

    private function seedKategori(): array
    {
        $data = [
            ['Terlambat shalat berjamaah', 'ringan', 5, 'Tidak hadir di masjid saat adzan tanpa uzur syar\'i.'],
            ['Terlambat masuk kelas', 'ringan', 5, 'Masuk kelas madrasah lebih dari 10 menit setelah bel.'],
            ['Pakaian tidak rapi', 'ringan', 5, 'Tidak memakai atribut seragam pondok dengan lengkap.'],
            ['Membuang sampah sembarangan', 'ringan', 5, 'Sampah tidak dibuang pada tempat yang disediakan.'],
            ['Tidak piket kamar', 'ringan', 5, 'Tidak melaksanakan jadwal piket kebersihan kamar.'],
            ['Bolos kegiatan madrasah', 'sedang', 15, 'Tidak mengikuti kegiatan belajar tanpa izin.'],
            ['Berkata kasar', 'sedang', 15, 'Mengucapkan kata tidak sopan kepada teman atau pengurus.'],
            ['Membawa HP tanpa izin', 'sedang', 20, 'Membawa alat komunikasi tanpa izin pengurus.'],
            ['Keluar pondok tanpa izin', 'sedang', 25, 'Meninggalkan area pondok tanpa izin tertulis.'],
            ['Merokok di lingkungan pondok', 'sedang', 25, 'Terdapat di area pondok dengan alat merokok.'],
            ['Berkelahi', 'berat', 50, 'Perkelahian fisik dengan santri lain.'],
            ['Merusak fasilitas pondok', 'berat', 40, 'Merusak sarana pondok dengan sengaja.'],
            ['Memalsukan tanda tangan izin', 'berat', 40, 'Memalsukan tanda tangan pengurus atau wali.'],
            ['Mencuri', 'berat', 75, 'Mengambil barang milik orang lain.'],
        ];

        $hasil = [];
        foreach ($data as [$nama, $tingkat, $poin, $deskripsi]) {
            $hasil[] = KategoriPelanggaran::updateOrCreate(
                ['nama' => $nama],
                ['tingkat' => $tingkat, 'poin' => $poin, 'deskripsi' => $deskripsi, 'aktif' => true]
            );
        }

        return $hasil;
    }

    private function seedPengaturan(): void
    {
        $data = [
            ['nama_pondok', 'Pondok Pesantren Al-Hikmah', 'Nama pondok', 'umum'],
            ['alamat_pondok', 'Jl. Raya Pesantren No. 1, Kabupaten Malang, Jawa Timur', 'Alamat pondok', 'umum'],
            ['sp1_poin', '30', 'Ambang poin SP 1', 'sp'],
            ['sp2_poin', '60', 'Ambang poin SP 2', 'sp'],
            ['sp3_poin', '100', 'Ambang poin SP 3', 'sp'],
            ['format_nomor_surat', 'SP-{level}/{urut}/PP-ALHIKMAH/{tahun_ajaran}', 'Format nomor surat', 'sp'],
            ['wali_fitur_aktif', '1', 'Fitur wali santri', 'wali'],
            ['wali_wajib', '0', 'Data wali wajib', 'wali'],
        ];

        foreach ($data as [$kunci, $nilai, $label, $grup]) {
            Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai, 'label' => $label, 'grup' => $grup]);
        }
    }

    private function seedTemplate(): TemplateSurat
    {
        TemplateSurat::query()->update(['aktif' => false]);

        return TemplateSurat::updateOrCreate(
            ['nama' => 'Template SP Utama'],
            [
                'kop' => "PONDOK PESANTREN AL-HIKMAH\nJl. Raya Pesantren No. 1, Kabupaten Malang, Jawa Timur\nWebsite: ponpes-alhikmah.test | Email: info@ponpes-alhikmah.test",
                'isi' => "Yang bertanda tangan di bawah ini, Pengurus Pondok Pesantren Al-Hikmah, menetapkan Surat Peringatan {{level_sp}} kepada santri:\n\nNama: {{nama_santri}}\nNIS: {{nis}}\nJenjang: {{jenjang}}\nKamar/Asrama: {{kamar}}\n\nBerdasarkan evaluasi kedisiplinan tahun ajaran {{tahun_ajaran}}, yang bersangkutan memperoleh poin pelanggaran sebagai berikut:\n\nPoin tahun ajaran berjalan: {{poin_tahun_ini}} poin\nPoin akumulasi selama mondok: {{poin_akumulasi}} poin\n\nPelanggaran pemicu:\n{{ringkasan_pelanggaran}}\n\nSehubungan dengan hal tersebut, santri wajib mengikuti pembinaan yang ditetapkan Keamanan Pondok dan menghadap Pengasuh. Surat peringatan ini berlaku sampai dengan berakhirnya tahun ajaran {{tahun_ajaran}}.\n\nDemikian surat peringatan ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.",
                'catatan_kaki' => 'Surat ini merupakan dokumen resmi Pondok Pesantren Al-Hikmah. Tembusan: arsip keamanan, wali santri.',
                'nama_keamanan' => 'Ust. Ahmad Fauzi',
                'jabatan_keamanan' => 'Kepala Keamanan',
                'nama_pengasuh' => 'KH. Abdul Rahman',
                'jabatan_pengasuh' => 'Pengasuh Pondok',
                'aktif' => true,
            ]
        );
    }

    private function seedSantri(array $jenjang, array $users): array
    {
        $daftar = [
            ['Muhammad Rizky Pratama', 'SMP', 2, 'A-01', 'Asrama Al-Farabi', 'wali'],
            ['Ahmad Fadhil Ramadhan', 'SMP', 1, 'A-02', 'Asrama Al-Farabi', null],
            ['Naufal Hakim', 'SMP', 3, 'A-03', 'Asrama Al-Farabi', null],
            ['Zaki Mubarok', 'SMP', 2, 'A-04', 'Asrama Al-Farabi', null],
            ['Hafizh Alfarizi', 'SMP', 1, 'B-01', 'Asrama Ibnu Sina', null],
            ['Rafi Aditya', 'SMP', 3, 'B-02', 'Asrama Ibnu Sina', 'wali2'],
            ['Fikri Maulana', 'SMP', 2, 'B-03', 'Asrama Ibnu Sina', null],
            ['Ilham Nur Hidayat', 'SMP', 1, 'B-04', 'Asrama Ibnu Sina', null],
            ['Abdullah Syafi\'i', 'SMA', 4, 'C-01', 'Asrama Al-Ghazali', null],
            ['Farhan Abdurrahman', 'SMA', 3, 'C-02', 'Asrama Al-Ghazali', null],
            ['Bagas Wicaksono', 'SMA', 2, 'C-03', 'Asrama Al-Ghazali', null],
            ['Yusuf Maulana', 'SMA', 4, 'C-04', 'Asrama Al-Ghazali', null],
            ['Dzaki Arkan', 'SMA', 1, 'D-01', 'Asrama Al-Khawarizmi', null],
            ['Rizal Fahmi', 'SMA', 3, 'D-02', 'Asrama Al-Khawarizmi', null],
            ['Hasan Albana', 'SMA', 2, 'D-03', 'Asrama Al-Khawarizmi', null],
            ['Taufik Hidayat', 'SMA', 4, 'D-04', 'Asrama Al-Khawarizmi', null],
            ['Imam Nawawi', 'PT', 6, 'E-01', 'Asrama Mahasiswa', null],
            ['Fauzan Abdillah', 'PT', 5, 'E-02', 'Asrama Mahasiswa', null],
            ['Sulaiman Haris', 'PT', 4, 'E-03', 'Asrama Mahasiswa', null],
            ['Aulia Rahman', 'PT', 6, 'E-04', 'Asrama Mahasiswa', null],
            ['Bintang Saputra', 'PT', 3, 'E-05', 'Asrama Mahasiswa', null],
            ['Khalid Musthafa', 'SMP', 2, 'A-05', 'Asrama Al-Farabi', null],
            ['Raihan Zulkarnain', 'SMA', 3, 'C-05', 'Asrama Al-Ghazali', null],
            ['Muhammad Iqbal', 'PT', 5, 'E-06', 'Asrama Mahasiswa', null],
        ];

        $hasil = [];
        $nomor = 1;

        foreach ($daftar as $item) {
            $nama = $item[0];
            $kode = $item[1];
            $tahunMasuk = 2026 - (int) $item[2];
            $kamar = $item[3];
            $asrama = $item[4];
            $waliKey = $item[5] ?? null;

            $waliId = $waliKey ? $users[$waliKey]->id : null;

            $santri = Santri::updateOrCreate(
                ['nis' => 'S'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT)],
                [
                    'nama' => $nama,
                    'jenjang_id' => $jenjang[$kode]->id,
                    'tahun_masuk' => $tahunMasuk,
                    'status' => 'aktif',
                    'kamar' => $kamar,
                    'asrama' => $asrama,
                    'nama_wali' => $waliId ? $users[$waliKey]->name : null,
                    'telepon_wali' => $waliId ? $users[$waliKey]->telepon : null,
                    'wali_user_id' => $waliId,
                    'pembimbing_id' => $nomor % 2 === 0 ? $users['ustaz']->id : $users['ustaz2']->id,
                    'catatan' => null,
                ]
            );

            $hasil[] = $santri;
            $nomor++;
        }

        return $hasil;
    }

    private function catatPelanggaran(Santri $santri, TahunAjaran $tahunAjaran, array $kategori, array $users, int $min, int $maks): void
    {
        $jumlah = mt_rand($min, $maks);
        $pencatat = mt_rand(0, 1) ? $users['keamanan'] : $users['ustaz'];

        for ($i = 0; $i < $jumlah; $i++) {
            /** @var KategoriPelanggaran $k */
            $k = $kategori[mt_rand(0, count($kategori) - 1)];

            $mulai = \Illuminate\Support\Carbon::parse($tahunAjaran->tanggal_mulai);
            $selesai = \Illuminate\Support\Carbon::parse($tahunAjaran->tanggal_selesai)->min(now());
            $tanggal = $mulai->copy()->addDays(mt_rand(0, max(1, $mulai->diffInDays($selesai))));

            Pelanggaran::create([
                'santri_id' => $santri->id,
                'kategori_id' => $k->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'dicatat_oleh' => $pencatat->id,
                'tanggal' => $tanggal->toDateString(),
                'tingkat' => $k->tingkat,
                'poin' => $k->poin,
                'catatan' => 'Dicatat oleh pengurus saat kegiatan '.($k->tingkat === 'berat' ? 'malam' : 'harian').'.',
                'status' => 'tercatat',
            ]);

            $this->urutanPelanggaran++;
        }

        app(PoinService::class)->sinkronSantri($santri, $tahunAjaran);
    }

    private function seedAntreanApproval(array $users, SuratPeringatanService $spService): void
    {
        $tahunIni = TahunAjaran::where('nama', '2026/2027')->first();
        $kandidat = Santri::query()
            ->where('poin_tahun_ini', '>=', 30)
            ->orderByDesc('poin_tahun_ini')
            ->limit(6)
            ->get();

        foreach ($kandidat as $index => $santri) {
            $sp = $spService->buatRekomendasi($santri, $users['keamanan'], 'Poin melewati ambang SP '.$santri->levelSpBerikutnya().'.');

            if (! $sp) {
                $sp = $santri->suratPeringatan()->where('tahun_ajaran_id', $tahunIni->id)->latest('id')->first();
            }

            if (! $sp) {
                continue;
            }

            if ($sp->status === 'draft') {
                if ($index === 0) {
                    continue; // sengaja dibiarkan draft
                }

                $spService->ajukan($sp, $users['ustaz'], 'Eskalasi kasus oleh ustaz pembimbing.');

                if ($index <= 2) {
                    continue; // menunggu Keamanan
                }

                $spService->verifikasi($sp->fresh(), $users['keamanan'], 'Pelanggaran sudah diverifikasi.');

                if ($index === 3) {
                    continue; // menunggu Pengasuh
                }

                $spService->setujui($sp->fresh(), $users['pengasuh'], 'Disetujui, lanjutkan pembinaan.');
            }
        }
    }

    private function seedSanksi(array $users): void
    {
        $terbit = SuratPeringatan::query()->where('status', 'terbit')->with('santri')->limit(4)->get();

        foreach ($terbit as $i => $sp) {
            Sanksi::updateOrCreate(
                ['santri_id' => $sp->santri_id, 'jenis' => 'Takzir dan bimbingan wali kelas'],
                [
                    'surat_peringatan_id' => $sp->id,
                    'deskripsi' => 'Membersihkan area masjid dan mengikuti bimbingan adab selama '.($i + 1).' pekan.',
                    'tanggal_mulai' => now()->subDays(10 + $i)->toDateString(),
                    'tanggal_selesai' => now()->addDays(4 + $i)->toDateString(),
                    'status' => $i < 2 ? 'selesai' : 'berjalan',
                    'pembina_id' => $users['keamanan']->id,
                ]
            );
        }
    }
}

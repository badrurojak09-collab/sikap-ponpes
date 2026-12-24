<?php

namespace App\Http\Controllers;

use App\Http\Requests\JenjangRequest;
use App\Http\Requests\KategoriRequest;
use App\Http\Requests\TahunAjaranRequest;
use App\Http\Requests\TemplateSuratRequest;
use App\Jobs\ArsipTahunanJob;
use App\Models\Jenjang;
use App\Models\KategoriPelanggaran;
use App\Models\Pengaturan;
use App\Models\TemplateSurat;
use App\Models\TahunAjaran;
use App\Services\AuditService;
use App\Services\ResetTahunanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Satu controller untuk master data yang semuanya hanya bisa dikelola admin.
 */
class MasterController extends Controller
{
    public function __construct(private AuditService $audit) {}

    /* ---------------------------- Jenjang ---------------------------- */

    public function jenjang()
    {
        return view('master.jenjang', ['daftar' => Jenjang::orderBy('urutan')->get()]);
    }

    public function simpanJenjang(JenjangRequest $request, ?Jenjang $jenjang = null)
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        if ($jenjang) {
            $lama = $jenjang->getAttributes();
            $jenjang->update($data);
            $this->audit->catat('ubah_jenjang', $jenjang, $lama, $jenjang->fresh()->getAttributes());
        } else {
            $jenjang = Jenjang::create($data);
            $this->audit->catat('tambah_jenjang', $jenjang, null, $jenjang->getAttributes());
        }

        return back()->with('sukses', 'Data jenjang disimpan.');
    }

    public function hapusJenjang(Jenjang $jenjang)
    {
        if ($jenjang->santri()->exists()) {
            return back()->with('galat', 'Jenjang masih dipakai data santri dan tidak bisa dihapus.');
        }

        $lama = $jenjang->getAttributes();
        $jenjang->delete();
        $this->audit->catat('hapus_jenjang', null, $lama, null);

        return back()->with('sukses', 'Jenjang dihapus.');
    }

    /* ------------------------- Tahun ajaran -------------------------- */

    public function tahunAjaran()
    {
        return view('master.tahun-ajaran', [
            'daftar' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
        ]);
    }

    public function simpanTahunAjaran(TahunAjaranRequest $request, ?TahunAjaran $tahunAjaran = null)
    {
        $data = $request->validated();
        $aktif = $request->boolean('aktif');

        if ($aktif) {
            TahunAjaran::query()->update(['aktif' => false]);
        }

        $data['aktif'] = $aktif;

        if ($tahunAjaran) {
            $lama = $tahunAjaran->getAttributes();
            $tahunAjaran->update($data);
            $this->audit->catat('ubah_tahun_ajaran', $tahunAjaran, $lama, $tahunAjaran->fresh()->getAttributes());
        } else {
            $tahunAjaran = TahunAjaran::create($data);
            $this->audit->catat('tambah_tahun_ajaran', $tahunAjaran, null, $tahunAjaran->getAttributes());
        }

        return back()->with('sukses', 'Tahun ajaran disimpan.');
    }

    public function hapusTahunAjaran(TahunAjaran $tahunAjaran)
    {
        if ($tahunAjaran->pelanggaran()->exists() || $tahunAjaran->suratPeringatan()->exists()) {
            return back()->with('galat', 'Tahun ajaran sudah memiliki data dan tidak bisa dihapus.');
        }

        $lama = $tahunAjaran->getAttributes();
        $tahunAjaran->delete();
        $this->audit->catat('hapus_tahun_ajaran', null, $lama, null);

        return back()->with('sukses', 'Tahun ajaran dihapus.');
    }

    public function aktifkanTahunAjaran(TahunAjaran $tahunAjaran)
    {
        TahunAjaran::query()->update(['aktif' => false]);
        $tahunAjaran->aktif = true;
        $tahunAjaran->save();

        $this->audit->catat('aktifkan_tahun_ajaran', $tahunAjaran);

        return back()->with('sukses', 'Tahun ajaran '.$tahunAjaran->nama.' sekarang aktif.');
    }

    public function tutupTahunAjaran(Request $request, TahunAjaran $tahunAjaran, ResetTahunanService $reset)
    {
        $request->validate([
            'konfirmasi' => ['accepted'],
        ], ['konfirmasi.accepted' => 'Centang konfirmasi sebelum menutup tahun ajaran.']);

        try {
            if ($request->boolean('lewat_antrean')) {
                ArsipTahunanJob::dispatch($tahunAjaran->id, $request->user()->id);

                return back()->with('sukses', 'Job arsip tahunan dimasukkan ke antrean. Jalankan queue worker untuk memprosesnya.');
            }

            $hasil = $reset->tutup($tahunAjaran, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with(
            'sukses',
            'Tahun ajaran ditutup. '.$hasil['jumlah_arsip'].' arsip santri dibuat. Tahun aktif: '.($hasil['tahun_berikutnya'] ?? '-')
        );
    }

    /* -------------------------- Kategori poin ------------------------ */

    public function kategori()
    {
        return view('master.kategori', [
            'daftar' => KategoriPelanggaran::orderBy('tingkat')->orderByDesc('poin')->get(),
        ]);
    }

    public function simpanKategori(KategoriRequest $request, ?KategoriPelanggaran $kategori = null)
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        if ($kategori) {
            $lama = $kategori->getAttributes();
            $kategori->update($data);
            $this->audit->catat('ubah_kategori', $kategori, $lama, $kategori->fresh()->getAttributes());
        } else {
            $kategori = KategoriPelanggaran::create($data);
            $this->audit->catat('tambah_kategori', $kategori, null, $kategori->getAttributes());
        }

        return back()->with('sukses', 'Kategori pelanggaran disimpan. Pelanggaran lama tetap memakai poin saat dicatat.');
    }

    public function hapusKategori(KategoriPelanggaran $kategori)
    {
        if ($kategori->pelanggaran()->exists()) {
            $kategori->aktif = false;
            $kategori->save();

            return back()->with('sukses', 'Kategori dipakai data lama, jadi hanya dinonaktifkan.');
        }

        $lama = $kategori->getAttributes();
        $kategori->delete();
        $this->audit->catat('hapus_kategori', null, $lama, null);

        return back()->with('sukses', 'Kategori dihapus.');
    }

    /* -------------------------- Template surat ----------------------- */

    public function template()
    {
        return view('master.template', [
            'daftar' => TemplateSurat::orderByDesc('aktif')->orderByDesc('id')->get(),
            'variabel' => TemplateSurat::VARIABEL,
        ]);
    }

    public function simpanTemplate(TemplateSuratRequest $request, ?TemplateSurat $template = null)
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        if ($data['aktif']) {
            TemplateSurat::query()->update(['aktif' => false]);
        }

        if ($template) {
            $lama = $template->getAttributes();
            $template->update($data);
            $this->audit->catat('ubah_template_surat', $template, $lama, $template->fresh()->getAttributes());
        } else {
            $template = TemplateSurat::create($data);
            $this->audit->catat('tambah_template_surat', $template, null, $template->getAttributes());
        }

        return back()->with('sukses', 'Template surat disimpan.');
    }

    /* ----------------------------- Pengaturan ------------------------ */

    public function pengaturan()
    {
        return view('master.pengaturan', [
            'nilai' => Pengaturan::semua(),
        ]);
    }

    public function simpanPengaturan(Request $request)
    {
        $data = $request->validate([
            'nama_pondok' => ['required', 'string', 'max:150'],
            'alamat_pondok' => ['nullable', 'string', 'max:255'],
            'sp1_poin' => ['required', 'integer', 'min:1', 'max:1000'],
            'sp2_poin' => ['required', 'integer', 'min:2', 'max:1000'],
            'sp3_poin' => ['required', 'integer', 'min:3', 'max:1000'],
            'format_nomor_surat' => ['required', 'string', 'max:120'],
            'wali_fitur_aktif' => ['nullable', 'boolean'],
            'wali_wajib' => ['nullable', 'boolean'],
        ]);

        if ($data['sp2_poin'] <= $data['sp1_poin'] || $data['sp3_poin'] <= $data['sp2_poin']) {
            return back()->with('galat', 'Ambang SP harus naik berurutan: SP1 < SP2 < SP3.')->withInput();
        }

        Pengaturan::simpan('nama_pondok', $data['nama_pondok'], 'Nama pondok', 'umum');
        Pengaturan::simpan('alamat_pondok', $data['alamat_pondok'] ?? '', 'Alamat pondok', 'umum');
        Pengaturan::simpan('sp1_poin', $data['sp1_poin'], 'Ambang poin SP 1', 'sp');
        Pengaturan::simpan('sp2_poin', $data['sp2_poin'], 'Ambang poin SP 2', 'sp');
        Pengaturan::simpan('sp3_poin', $data['sp3_poin'], 'Ambang poin SP 3', 'sp');
        Pengaturan::simpan('format_nomor_surat', $data['format_nomor_surat'], 'Format nomor surat SP', 'sp');
        Pengaturan::simpan('wali_fitur_aktif', $request->boolean('wali_fitur_aktif'), 'Fitur wali santri', 'wali');
        Pengaturan::simpan('wali_wajib', $request->boolean('wali_wajib'), 'Data wali wajib', 'wali');

        Cache::forget(Pengaturan::CACHE_KEY);

        return back()->with('sukses', 'Pengaturan sistem disimpan.');
    }
}

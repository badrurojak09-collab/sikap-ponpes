<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuratPeringatan extends Model
{
    protected $table = 'surat_peringatan';

    protected $fillable = [
        'nomor_surat', 'santri_id', 'tahun_ajaran_id', 'level', 'status',
        'poin_pemicu', 'poin_tahun_ini', 'poin_akumulasi', 'alasan',
        'catatan_keamanan', 'catatan_pengasuh', 'catatan_penolakan',
        'dibuat_oleh', 'diverifikasi_oleh', 'disetujui_oleh',
        'diajukan_pada', 'diverifikasi_pada', 'disetujui_pada', 'tanggal_terbit',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'poin_pemicu' => 'integer',
            'poin_tahun_ini' => 'integer',
            'poin_akumulasi' => 'integer',
            'diajukan_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
            'disetujui_pada' => 'datetime',
            'tanggal_terbit' => 'date',
        ];
    }

    public const STATUS = [
        'draft' => 'Draft',
        'menunggu_keamanan' => 'Menunggu Keamanan',
        'menunggu_pengasuh' => 'Menunggu Pengasuh',
        'terbit' => 'Terbit',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const STATUS_LENCANA = [
        'draft' => 'lencana-netral',
        'menunggu_keamanan' => 'lencana-info',
        'menunggu_pengasuh' => 'lencana-emas',
        'terbit' => 'lencana-ringan',
        'ditolak' => 'lencana-berat',
        'dibatalkan' => 'lencana-netral',
    ];

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(SpPersetujuan::class)->orderBy('created_at');
    }

    public function labelLevel(): string
    {
        return 'SP '.$this->level;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function kelasStatus(): string
    {
        return self::STATUS_LENCANA[$this->status] ?? 'lencana-netral';
    }

    public function sudahTerbit(): bool
    {
        return $this->status === 'terbit';
    }

    public function menungguKeamanan(): bool
    {
        return $this->status === 'menunggu_keamanan';
    }

    public function menungguPengasuh(): bool
    {
        return $this->status === 'menunggu_pengasuh';
    }
}

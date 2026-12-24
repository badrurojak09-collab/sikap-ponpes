<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpPersetujuan extends Model
{
    protected $table = 'sp_persetujuan';

    public $timestamps = false;

    protected $fillable = [
        'surat_peringatan_id', 'user_id', 'aksi', 'dari_status', 'ke_status', 'catatan', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public const AKSI = [
        'diajukan' => 'Diajukan',
        'eskalasi' => 'Eskalasi Ustaz',
        'verifikasi' => 'Verifikasi Keamanan',
        'approval' => 'Approval Pengasuh',
        'penolakan' => 'Penolakan',
        'pembatalan' => 'Pembatalan',
    ];

    public function suratPeringatan(): BelongsTo
    {
        return $this->belongsTo(SuratPeringatan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function labelAksi(): string
    {
        return self::AKSI[$this->aksi] ?? $this->aksi;
    }
}

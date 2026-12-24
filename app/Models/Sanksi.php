<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sanksi extends Model
{
    protected $table = 'sanksi';

    protected $fillable = [
        'santri_id', 'surat_peringatan_id', 'jenis', 'deskripsi',
        'tanggal_mulai', 'tanggal_selesai', 'status', 'pembina_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function suratPeringatan(): BelongsTo
    {
        return $this->belongsTo(SuratPeringatan::class);
    }

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembina_id');
    }

    public function labelStatus(): string
    {
        return $this->status === 'berjalan' ? 'Berjalan' : 'Selesai';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipTahunan extends Model
{
    protected $table = 'arsip_tahunan';

    protected $fillable = [
        'santri_id', 'tahun_ajaran_id', 'total_poin', 'jumlah_pelanggaran',
        'jumlah_sp', 'sp_tertinggi', 'ringkasan', 'diarsipkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'ringkasan' => 'array',
            'diarsipkan_pada' => 'datetime',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pelanggaran extends Model
{
    use HasFactory;

    protected $table = 'pelanggaran';

    protected $fillable = [
        'santri_id', 'kategori_id', 'tahun_ajaran_id', 'dicatat_oleh',
        'tanggal', 'tingkat', 'poin', 'catatan', 'bukti_path', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'poin' => 'integer',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPelanggaran::class, 'kategori_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', '!=', 'dibatalkan');
    }

    public function labelTingkat(): string
    {
        return KategoriPelanggaran::TINGKAT[$this->tingkat] ?? $this->tingkat;
    }
}

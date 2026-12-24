<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriPelanggaran extends Model
{
    protected $table = 'kategori_pelanggaran';

    protected $fillable = ['nama', 'tingkat', 'poin', 'deskripsi', 'aktif'];

    protected function casts(): array
    {
        return [
            'poin' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public const TINGKAT = ['ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat'];

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(Pelanggaran::class, 'kategori_id');
    }

    public function labelTingkat(): string
    {
        return self::TINGKAT[$this->tingkat] ?? $this->tingkat;
    }
}

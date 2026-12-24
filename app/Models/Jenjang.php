<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jenjang extends Model
{
    protected $table = 'jenjang';

    protected $fillable = ['nama', 'kode', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function santri(): HasMany
    {
        return $this->hasMany(Santri::class);
    }

    public static function opsi(): array
    {
        return static::query()->orderBy('urutan')->pluck('nama', 'id')->all();
    }
}

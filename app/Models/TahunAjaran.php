<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected $fillable = ['nama', 'tanggal_mulai', 'tanggal_selesai', 'aktif', 'ditutup_pada'];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'aktif' => 'boolean',
            'ditutup_pada' => 'datetime',
        ];
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(Pelanggaran::class);
    }

    public function suratPeringatan(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class);
    }

    public function arsip(): HasMany
    {
        return $this->hasMany(ArsipTahunan::class);
    }

    public static function aktif(): ?self
    {
        return static::query()->where('aktif', true)->orderByDesc('tanggal_mulai')->first();
    }

    public function sudahDitutup(): bool
    {
        return $this->ditutup_pada !== null;
    }
}

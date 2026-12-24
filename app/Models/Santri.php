<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Santri extends Model
{
    use HasFactory;

    protected $table = 'santri';

    protected $fillable = [
        'nis', 'nama', 'jenjang_id', 'tahun_masuk', 'status', 'kamar', 'asrama',
        'nama_wali', 'telepon_wali', 'wali_user_id', 'pembimbing_id',
        'poin_tahun_ini', 'poin_akumulasi', 'sp_level_aktif', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tahun_masuk' => 'integer',
            'poin_tahun_ini' => 'integer',
            'poin_akumulasi' => 'integer',
            'sp_level_aktif' => 'integer',
        ];
    }

    public const STATUS = ['aktif' => 'Aktif', 'lulus' => 'Lulus', 'keluar' => 'Keluar'];

    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_user_id');
    }

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_id');
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(Pelanggaran::class);
    }

    public function suratPeringatan(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class);
    }

    public function sanksi(): HasMany
    {
        return $this->hasMany(Sanksi::class);
    }

    public function arsipTahunan(): HasMany
    {
        return $this->hasMany(ArsipTahunan::class);
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', 'aktif');
    }

    public function scopeJenjang(Builder $q, ?int $jenjangId): Builder
    {
        return $jenjangId ? $q->where('jenjang_id', $jenjangId) : $q;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Nomor urut SP berikutnya yang mungkin dicapai (1-3). */
    public function levelSpBerikutnya(): int
    {
        return min(3, $this->sp_level_aktif + 1);
    }

    public function spAktif(): ?SuratPeringatan
    {
        return $this->suratPeringatan()
            ->whereIn('status', ['draft', 'menunggu_keamanan', 'menunggu_pengasuh', 'terbit'])
            ->orderByDesc('level')
            ->first();
    }

    public function labelSp(): string
    {
        return $this->sp_level_aktif > 0 ? 'SP'.$this->sp_level_aktif : 'Belum ada SP';
    }
}

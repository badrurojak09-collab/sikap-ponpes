<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_KEAMANAN = 'keamanan';

    public const ROLE_USTAZ = 'ustaz';

    public const ROLE_PENGASUH = 'pengasuh';

    public const ROLE_PEMILIK = 'pemilik';

    public const ROLE_WALI = 'wali_santri';

    public const DAFTAR_ROLE = [
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_KEAMANAN => 'Keamanan / Kedisiplinan',
        self::ROLE_USTAZ => 'Ustaz / Musyrif',
        self::ROLE_PENGASUH => 'Pengasuh',
        self::ROLE_PEMILIK => 'Pemilik Yayasan / Ketua',
        self::ROLE_WALI => 'Wali Santri',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'telepon',
        'aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function labelRole(): string
    {
        return self::DAFTAR_ROLE[$this->role] ?? $this->role;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isKeamanan(): bool
    {
        return $this->role === self::ROLE_KEAMANAN;
    }

    public function isUstaz(): bool
    {
        return $this->role === self::ROLE_USTAZ;
    }

    public function isPengasuh(): bool
    {
        return $this->role === self::ROLE_PENGASUH;
    }

    public function isPemilik(): bool
    {
        return $this->role === self::ROLE_PEMILIK;
    }

    public function isWali(): bool
    {
        return $this->role === self::ROLE_WALI;
    }

    /** Peran yang boleh menginput pelanggaran. */
    public function bisaInputPelanggaran(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_KEAMANAN, self::ROLE_USTAZ], true);
    }

    /** Peran staf internal (bukan wali, bukan pemilik read-only). */
    public function isStaf(): bool
    {
        return ! $this->isWali() && ! $this->isPemilik();
    }

    /** Santri yang menjadi tanggung jawab ustaz ini. */
    public function santriBimbingan(): HasMany
    {
        return $this->hasMany(Santri::class, 'pembimbing_id');
    }

    /** Santri yang terhubung dengan akun wali ini. */
    public function santriWali(): HasMany
    {
        return $this->hasMany(Santri::class, 'wali_user_id');
    }
}

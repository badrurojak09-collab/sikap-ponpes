<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = ['kunci', 'nilai', 'label', 'grup'];

    public const CACHE_KEY = 'pengaturan.semua';

    public static function semua(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            return static::query()->pluck('nilai', 'kunci')->all();
        });
    }

    public static function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        $nilai = self::semua()[$kunci] ?? null;

        return $nilai === null || $nilai === '' ? $bawaan : $nilai;
    }

    public static function teks(string $kunci, string $bawaan = ''): string
    {
        return (string) self::ambil($kunci, $bawaan);
    }

    public static function angka(string $kunci, int $bawaan = 0): int
    {
        return (int) self::ambil($kunci, $bawaan);
    }

    public static function nyala(string $kunci, bool $bawaan = false): bool
    {
        $nilai = self::ambil($kunci, $bawaan ? '1' : '0');

        return in_array((string) $nilai, ['1', 'true', 'on', 'ya'], true);
    }

    public static function simpan(string $kunci, mixed $nilai, ?string $label = null, string $grup = 'umum'): void
    {
        static::updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => is_bool($nilai) ? ($nilai ? '1' : '0') : (string) $nilai, 'label' => $label, 'grup' => $grup]
        );

        Cache::forget(self::CACHE_KEY);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}

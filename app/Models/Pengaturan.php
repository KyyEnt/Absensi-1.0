<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    public const CREATED_AT = null;

    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['kunci', 'nilai'];

    public static function ambil(string $kunci, ?string $bawaan = null): ?string
    {
        return static::query()->whereKey($kunci)->value('nilai') ?? $bawaan;
    }

    /**
     * Ambil banyak pengaturan sekaligus dalam satu query.
     *
     * @param  array<string, string|null>  $bawaan  kunci => nilai bawaan
     * @return array<string, string|null>
     */
    public static function ambilBanyak(array $bawaan): array
    {
        $tersimpan = static::query()->whereIn('kunci', array_keys($bawaan))->pluck('nilai', 'kunci')->all();

        $hasil = [];

        foreach ($bawaan as $kunci => $nilaiBawaan) {
            $hasil[$kunci] = $tersimpan[$kunci] ?? $nilaiBawaan;
        }

        return $hasil;
    }

    public static function simpan(string $kunci, ?string $nilai): void
    {
        static::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }
}

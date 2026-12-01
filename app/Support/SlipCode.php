<?php

namespace App\Support;

/**
 * Kode verifikasi slip: "s{id}-{hmac}" untuk simpanan, "a{id}_{id}...-{hmac}" untuk angsuran.
 * Tidak bisa dipalsukan tanpa APP_KEY.
 */
class SlipCode
{
    public static function simpanan(int $savingId): string
    {
        return self::make('s'.$savingId);
    }

    /** @param  list<int>  $installmentIds */
    public static function angsuran(array $installmentIds): string
    {
        sort($installmentIds);

        return self::make('a'.implode('_', $installmentIds));
    }

    /** @return array{jenis: string, ids: list<int>}|null */
    public static function resolve(string $kode): ?array
    {
        if (! preg_match('/^([sa])([\d_]{1,200})-([a-f0-9]{12})$/', $kode, $m) || ! hash_equals(self::sign($m[1].$m[2]), $m[3])) {
            return null;
        }

        return ['jenis' => $m[1] === 's' ? 'simpanan' : 'angsuran', 'ids' => array_map('intval', explode('_', $m[2]))];
    }

    private static function make(string $body): string
    {
        return $body.'-'.self::sign($body);
    }

    private static function sign(string $body): string
    {
        return substr(hash_hmac('sha256', 'slip:'.$body, (string) config('app.key')), 0, 12);
    }
}

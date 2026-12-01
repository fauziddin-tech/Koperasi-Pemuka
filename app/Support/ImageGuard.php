<?php

namespace App\Support;

/**
 * Batas ukuran gambar sebelum diproses GD. Gambar 5 MB bisa berukuran 20.000 x 20.000 piksel
 * ("decompression bomb") dan menghabiskan memori server saat dibuka.
 */
class ImageGuard
{
    /** Di atas ini ditolak (kamera HP 50 MP = sekitar 50 juta piksel). */
    public const MAKS_PIKSEL = 60_000_000;

    /** Di atas ini tidak diolah GD (disimpan apa adanya) agar tidak kehabisan memori. */
    public const MAKS_OLAH = 24_000_000;

    /** @param  array{0:int,1:int}|false  $info hasil getimagesize() */
    public static function terlaluBesar(array|false $info): bool
    {
        return $info !== false && ($info[0] * $info[1] > self::MAKS_PIKSEL || $info[0] > 20000 || $info[1] > 20000);
    }

    /** @param  array{0:int,1:int}|false  $info */
    public static function bolehDiolah(array|false $info): bool
    {
        return $info !== false && $info[0] * $info[1] <= self::MAKS_OLAH;
    }
}

<?php

namespace App\Support;

class Rupiah
{
    public static function format(int|float|null $nilai, bool $prefix = true): string
    {
        $nilai = (int) round((float) $nilai);
        $s = number_format(abs($nilai), 0, ',', '.');

        return ($nilai < 0 ? '-' : '').($prefix ? 'Rp '.$s : $s);
    }

    /** Ubah input "1.500.000" / "Rp 1.500.000" / "1500000" menjadi integer. */
    public static function parse(mixed $input): int
    {
        if (is_int($input)) {
            return $input;
        }

        return (int) preg_replace('/[^0-9]/', '', (string) $input);
    }
}

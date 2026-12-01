<?php

namespace App\Support;

/**
 * Membuat tautan wa.me (gratis, tanpa API berbayar). Pengurus cukup klik,
 * WhatsApp terbuka dengan pesan yang sudah terisi, lalu tekan kirim.
 */
class WhatsApp
{
    public static function normalisasi(?string $no): ?string
    {
        $no = preg_replace('/[^0-9]/', '', (string) $no);
        if ($no === '') {
            return null;
        }
        if (str_starts_with($no, '0')) {
            $no = '62'.substr($no, 1);
        } elseif (str_starts_with($no, '8')) {
            $no = '62'.$no;
        }

        return $no;
    }

    public static function link(?string $no, string $pesan): ?string
    {
        $no = self::normalisasi($no);

        return $no ? 'https://wa.me/'.$no.'?text='.rawurlencode($pesan) : null;
    }
}

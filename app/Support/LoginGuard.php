<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Pembatas percobaan login berlapis (PIN 6 angka mudah ditebak bila tidak dibatasi):
 *  1. per akun  : 5 salah  -> kunci 15 menit
 *  2. per akun  : 15 salah dalam 24 jam -> kunci 24 jam (dibuka lebih cepat bila pengurus mereset PIN)
 *  3. per IP    : 30 salah dalam 1 jam  -> IP diblokir 1 jam (mencegah tebak 1 PIN ke banyak akun)
 */
class LoginGuard
{
    public const SINGKAT = 5;

    public const HARIAN = 15;

    public const PER_IP = 30;

    public static function kunciAkun(?User $user, string $input): string
    {
        return $user ? (string) $user->id : 'x:'.Str::lower(trim($input));
    }

    /** Pesan penolakan bila sedang dikunci, atau null bila boleh mencoba. */
    public static function ditolak(?User $user, string $input, string $ip): ?string
    {
        $akun = self::kunciAkun($user, $input);
        if (RateLimiter::tooManyAttempts('login-ip|'.$ip, self::PER_IP)) {
            return 'Terlalu banyak percobaan login gagal dari jaringan ini. Coba lagi dalam '.self::menit('login-ip|'.$ip).' menit.';
        }
        if (RateLimiter::tooManyAttempts('login-hari|'.$akun, self::HARIAN)) {
            return 'Akun dikunci karena terlalu banyak percobaan salah. Hubungi pengurus untuk reset PIN, atau coba lagi besok.';
        }
        if (RateLimiter::tooManyAttempts('login|'.$akun, self::SINGKAT)) {
            return 'Terlalu banyak percobaan salah. Akun dikunci sementara, coba lagi dalam '.self::menit('login|'.$akun).' menit.';
        }

        return null;
    }

    /** Catat kegagalan; mengembalikan sisa percobaan sebelum kunci 15 menit. */
    public static function gagal(?User $user, string $input, string $ip): int
    {
        $akun = self::kunciAkun($user, $input);
        RateLimiter::hit('login|'.$akun, 15 * 60);
        RateLimiter::hit('login-ip|'.$ip, 60 * 60);
        $hari = RateLimiter::hit('login-hari|'.$akun, 24 * 60 * 60);
        if ($user && $hari === self::HARIAN) {
            ActivityLog::catat('login.dikunci', "Akun {$user->username} dikunci 24 jam setelah ".self::HARIAN." percobaan login gagal (IP terakhir {$ip})");
        }

        return RateLimiter::remaining('login|'.$akun, self::SINGKAT);
    }

    public static function berhasil(User $user): void
    {
        RateLimiter::clear('login|'.$user->id);
        RateLimiter::clear('login-hari|'.$user->id);
    }

    /** Dipanggil saat pengurus mereset PIN / password: kunci akun dibuka. */
    public static function bukaKunci(User $user): void
    {
        self::berhasil($user);
    }

    private static function menit(string $key): int
    {
        return max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
    }
}

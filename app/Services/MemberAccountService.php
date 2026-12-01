<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Akun portal anggota: username = No. HP (format 08xxxxxxxxxx), password = PIN 6 angka.
 * Bila anggota tidak punya No. HP atau nomornya dipakai akun lain, username = No. Anggota (huruf kecil).
 */
class MemberAccountService
{
    /** Normalisasi No. HP ke bentuk 08xxxxxxxxxx; null bila tidak valid. */
    public static function canonicalPhone(?string $raw): ?string
    {
        $d = preg_replace('/\D/', '', (string) $raw);
        if (str_starts_with($d, '62')) {
            $d = '0'.substr($d, 2);
        } elseif (str_starts_with($d, '8')) {
            $d = '0'.$d;
        }

        return preg_match('/^08\d{7,12}$/', $d) ? $d : null;
    }

    public static function isWeakPin(string $pin): bool
    {
        if (! preg_match('/^\d{6}$/', $pin)) {
            return true;
        }
        if (count(array_unique(str_split($pin))) <= 2) {
            return true; // 111111, 121212, 112211, ...
        }
        $naik = $turun = true;
        for ($i = 1; $i < 6; $i++) {
            $naik = $naik && ((int) $pin[$i] === ((int) $pin[$i - 1] + 1) % 10);
            $turun = $turun && ((int) $pin[$i] === ((int) $pin[$i - 1] + 9) % 10);
        }

        return $naik || $turun || in_array($pin, ['123123', '102030', '147258', '159753'], true);
    }

    public static function generatePin(): string
    {
        do {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (self::isWeakPin($pin));

        return $pin;
    }

    /** Username yang seharusnya dipakai anggota ini. */
    public function usernameFor(Member $m, ?int $ignoreUserId = null): string
    {
        $taken = fn (string $u) => User::where('username', $u)->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))->exists();
        $phone = self::canonicalPhone($m->no_hp);
        if ($phone && ! $taken($phone)) {
            return $phone;
        }
        $base = Str::lower($m->no_anggota);
        $u = $base;
        while ($taken($u)) {
            $u = $base.'-'.random_int(10, 99);
        }

        return $u;
    }

    /** Buat akun baru atau reset PIN akun yang ada. Mengembalikan PIN baru (tampilkan sekali). */
    public function buatAtauReset(Member $m): string
    {
        $pin = self::generatePin();
        $user = $m->user;
        if ($user) {
            $user->update(['username' => $this->usernameFor($m, $user->id), 'password' => $pin, 'is_active' => $m->status === 'aktif']);
        } else {
            $user = User::create(['name' => $m->nama, 'username' => $this->usernameFor($m), 'role' => 'anggota', 'password' => $pin, 'is_active' => $m->status === 'aktif']);
            $m->update(['user_id' => $user->id]);
            $m->setRelation('user', $user);
        }

        \App\Support\LoginGuard::bukaKunci($user);

        return $pin;
    }

    /** Samakan username dengan No. HP terbaru (dipanggil setelah data anggota diubah). */
    public function sinkronUsername(Member $m): void
    {
        if (! $m->user) {
            return;
        }
        $baru = $this->usernameFor($m, $m->user->id);
        if ($baru !== $m->user->username) {
            $lama = $m->user->username;
            $m->user->update(['username' => $baru]);
            ActivityLog::catat('akun.username', "Username login {$m->nama} berubah {$lama} -> {$baru}");
        }
    }

    /** Pesan WhatsApp berisi info login untuk anggota. */
    public static function pesanLogin(Member $m, string $pin): string
    {
        return 'Assalamualaikum / Salam sejahtera Bapak/Ibu '.$m->nama.",\n\nAkun portal anggota ".\App\Models\Setting::get('nama_koperasi')
            ." Anda:\n".url('/')."\nLogin: ".($m->user?->username ?? '-')."\nPIN: {$pin}\n\nDi portal Anda bisa melihat saldo simpanan, pinjaman, dan kartu anggota."
            ."\nSegera ganti PIN setelah login dan jangan beritahukan PIN kepada siapa pun. Terima kasih.";
    }
}

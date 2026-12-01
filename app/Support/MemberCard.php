<?php

namespace App\Support;

use App\Models\Member;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Kode verifikasi kartu anggota: "<id>-<12 karakter HMAC>".
 * Tidak bisa ditebak tanpa APP_KEY, dan tidak perlu disimpan di database.
 */
class MemberCard
{
    public static function code(Member $member): string
    {
        return $member->id.'-'.self::sign($member->id);
    }

    public static function resolve(string $code): ?Member
    {
        if (! preg_match('/^(\d+)-([a-f0-9]{12})$/', $code, $m) || ! hash_equals(self::sign((int) $m[1]), $m[2])) {
            return null;
        }

        return Member::find((int) $m[1]);
    }

    public static function verifyUrl(Member $member): string
    {
        return route('kartu.verifikasi', self::code($member));
    }

    /** QR code sebagai SVG inline (tanpa GD/Imagick). */
    public static function qrSvg(string $text, int $size = 240): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($text);

        return preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
    }

    private static function sign(int $id): string
    {
        return substr(hash_hmac('sha256', 'kartu-anggota:'.$id, (string) config('app.key')), 0, 12);
    }
}

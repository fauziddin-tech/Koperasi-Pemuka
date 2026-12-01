<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Pengirim WhatsApp lewat gateway pihak ketiga.
 *  - fonnte : https://fonnte.com  (token dari dashboard Fonnte)
 *  - wablas : https://wablas.com  (token + alamat server, mis. https://jogja.wablas.com)
 *  - uji    : tidak mengirim apa pun, hanya dicatat (untuk mencoba pengaturan)
 */
class WhatsAppGateway
{
    public const PROVIDERS = ['uji' => 'Mode uji (tidak benar-benar mengirim)', 'fonnte' => 'Fonnte', 'wablas' => 'Wablas'];

    public function provider(): string
    {
        $p = (string) Setting::get('wa_provider');

        return array_key_exists($p, self::PROVIDERS) ? $p : 'uji';
    }

    public static function token(): string
    {
        $enc = (string) Setting::get('wa_token');
        if ($enc === '') {
            return '';
        }
        try {
            return Crypt::decryptString($enc);
        } catch (Throwable) {
            return '';
        }
    }

    public function siap(): bool
    {
        return $this->provider() === 'uji' || self::token() !== '';
    }

    /** @return array{ok: bool, respons: string} */
    public function kirim(string $noHp, string $pesan): array
    {
        $no = WhatsApp::normalisasi($noHp);
        if (! $no) {
            return ['ok' => false, 'respons' => 'Nomor HP tidak valid'];
        }

        try {
            return match ($this->provider()) {
                'fonnte' => $this->fonnte($no, $pesan),
                'wablas' => $this->wablas($no, $pesan),
                default => ['ok' => true, 'respons' => 'Mode uji: pesan tidak dikirim'],
            };
        } catch (Throwable $e) {
            return ['ok' => false, 'respons' => mb_substr($e->getMessage(), 0, 500)];
        }
    }

    private function fonnte(string $no, string $pesan): array
    {
        $res = Http::timeout(20)->asForm()->withHeaders(['Authorization' => self::token()])
            ->post('https://api.fonnte.com/send', ['target' => $no, 'message' => $pesan, 'countryCode' => '62', 'delay' => '2']);
        $ok = $res->successful() && (bool) $res->json('status');

        return ['ok' => $ok, 'respons' => mb_substr($res->body(), 0, 1000)];
    }

    private function wablas(string $no, string $pesan): array
    {
        $base = rtrim((string) Setting::get('wa_url'), '/');
        if (! preg_match('#^https://[a-z0-9.-]+$#i', $base)) {
            return ['ok' => false, 'respons' => 'Alamat server Wablas belum diisi / tidak valid (contoh: https://jogja.wablas.com)'];
        }
        $res = Http::timeout(20)->asForm()->withHeaders(['Authorization' => self::token()])
            ->post($base.'/api/send-message', ['phone' => $no, 'message' => $pesan]);
        $ok = $res->successful() && (bool) $res->json('status');

        return ['ok' => $ok, 'respons' => mb_substr($res->body(), 0, 1000)];
    }
}

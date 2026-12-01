<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'nama_koperasi' => 'Koperasi Simpan Pinjam Warga Pemuka',
        'alamat_koperasi' => '',
        'no_wa_koperasi' => '',
        'nama_ketua' => '',
        'jabatan_ttd' => 'Ketua',
        'simpanan_pokok' => 100000,
        'simpanan_wajib' => 50000,
        'bunga_pinjaman' => 1.5,
        'biaya_admin_persen' => 1,
        'maks_tenor' => 24,
        'maks_pinjaman' => 10000000,
        'pendaftaran_online' => 1,
        'shu_jasa_modal' => 25,
        'shu_jasa_usaha' => 25,
        'shu_cadangan' => 30,
        'shu_lainnya' => 20,
        'wa_aktif' => 0,
        'wa_provider' => 'uji',
        'wa_token' => '',
        'wa_url' => '',
        'wa_hari' => '3,0',
        'wa_ulang' => 7,
        'wa_template' => '',
        'wa_wajib_aktif' => 0,
        'wa_wajib_tanggal' => 5,
        'wa_wajib_ulang' => 20,
        'wa_wajib_template' => '',
        'rekening' => '[]',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings.all');
    }
}

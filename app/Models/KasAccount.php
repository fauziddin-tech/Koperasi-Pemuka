<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KasAccount extends Model
{
    protected $fillable = ['nama', 'jenis', 'bank', 'nomor', 'atas_nama', 'tampil_transfer', 'aktif', 'urutan'];

    protected function casts(): array
    {
        return ['tampil_transfer' => 'boolean', 'aktif' => 'boolean'];
    }

    private static ?int $tunaiId = null;

    /** ID akun Kas Tunai (dipakai untuk transaksi tanpa akun / data lama). */
    public static function tunaiId(): int
    {
        if (self::$tunaiId && static::whereKey(self::$tunaiId)->exists()) {
            return self::$tunaiId;
        }
        $id = static::where('jenis', 'tunai')->orderBy('id')->value('id')
            ?? static::create(['nama' => 'Kas Tunai', 'jenis' => 'tunai', 'tampil_transfer' => false, 'aktif' => true])->id;

        return self::$tunaiId = (int) $id;
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true);
    }

    /** Daftar akun untuk pilihan di form (Kas Tunai paling atas). */
    public static function pilihan()
    {
        self::tunaiId();

        return static::aktif()->orderByRaw("CASE WHEN jenis = 'tunai' THEN 0 ELSE 1 END")->orderBy('urutan')->orderBy('id')->get();
    }

    public function isBank(): bool
    {
        return $this->jenis === 'bank';
    }

    public function label(): string
    {
        return $this->isBank() ? trim(($this->bank ?: $this->nama).' '.$this->nomor) : $this->nama;
    }

    public function labelTransfer(): string
    {
        return trim(($this->bank ?: $this->nama).' '.$this->nomor.($this->atas_nama ? ' a.n. '.$this->atas_nama : ''));
    }
}

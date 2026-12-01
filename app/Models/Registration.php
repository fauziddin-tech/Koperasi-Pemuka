<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Registration extends Model
{
    protected $fillable = [
        'kode', 'nama', 'nik', 'blok', 'no_rumah', 'no_hp', 'alamat', 'catatan',
        'status', 'alasan_tolak', 'member_id', 'diproses_oleh', 'diproses_at', 'ip',
    ];

    protected $attributes = ['status' => 'menunggu'];

    protected function casts(): array
    {
        return ['diproses_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    /** Kode unik tanpa huruf/angka yang mirip (0/O, 1/I), mis. "DF-7K3MQ9". */
    public static function kodeBaru(): string
    {
        $abc = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $kode = 'DF-';
            for ($i = 0; $i < 6; $i++) {
                $kode .= $abc[random_int(0, strlen($abc) - 1)];
            }
        } while (static::where('kode', $kode)->exists());

        return $kode;
    }

    public function rumah(): string
    {
        return trim('Blok '.$this->blok.' No. '.$this->no_rumah);
    }

    public function statusLabel(): string
    {
        return ['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'][$this->status] ?? $this->status;
    }

    public function namaDepan(): string
    {
        return Str::before(trim($this->nama), ' ') ?: $this->nama;
    }
}

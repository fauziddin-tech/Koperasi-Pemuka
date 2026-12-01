<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'aksi', 'keterangan', 'ip'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function catat(string $aksi, string $keterangan): void
    {
        static::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'keterangan' => mb_substr($keterangan, 0, 255),
            'ip' => request()?->ip(),
        ]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['member_id', 'installment_id', 'jenis', 'periode', 'no_hp', 'pesan', 'provider', 'status', 'respons'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }

    public function jenisLabel(): string
    {
        return match (true) {
            $this->jenis === 'telat' => 'Terlambat',
            $this->jenis === 'h-0' => 'Hari H',
            $this->jenis === 'wajib-1' => 'Simpanan wajib '.tgl($this->periode.'-01', 'M Y'),
            $this->jenis === 'wajib-2' => 'Simpanan wajib '.tgl($this->periode.'-01', 'M Y').' (ke-2)',
            str_starts_with($this->jenis, 'h-') => 'H-'.substr($this->jenis, 2),
            default => 'Uji coba',
        };
    }
}

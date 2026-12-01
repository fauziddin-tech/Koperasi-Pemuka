<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Saving extends Model
{
    public const JENIS = [
        'pokok' => 'Simpanan Pokok',
        'wajib' => 'Simpanan Wajib',
        'sukarela' => 'Simpanan Sukarela',
    ];

    public const TIPE = ['setor' => 'Setoran', 'tarik' => 'Penarikan'];

    protected $fillable = ['member_id', 'jenis', 'tipe', 'jumlah', 'tanggal', 'periode', 'keterangan', 'created_by', 'kas_account_id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'jumlah' => 'integer'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function kas(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'kas_account_id');
    }
}

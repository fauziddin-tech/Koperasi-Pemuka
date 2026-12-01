<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Installment extends Model
{
    protected $fillable = ['loan_id', 'angsuran_ke', 'jatuh_tempo', 'pokok', 'bunga', 'denda', 'tanggal_bayar', 'metode', 'payment_confirmation_id', 'diterima_oleh', 'kas_account_id'];

    protected function casts(): array
    {
        return [
            'jatuh_tempo' => 'date',
            'tanggal_bayar' => 'date',
            'pokok' => 'integer',
            'bunga' => 'integer',
            'denda' => 'integer',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function jumlah(): int
    {
        return $this->pokok + $this->bunga;
    }

    public function isLunas(): bool
    {
        return $this->tanggal_bayar !== null;
    }

    public function isTerlambat(): bool
    {
        return ! $this->isLunas() && $this->jatuh_tempo->lt(today());
    }

    public function kas(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'kas_account_id');
    }
}

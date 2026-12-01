<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShuAllocation extends Model
{
    protected $fillable = ['shu_period_id', 'member_id', 'saldo_simpanan', 'bunga_dibayar', 'jasa_modal', 'jasa_usaha', 'total'];

    public function period(): BelongsTo
    {
        return $this->belongsTo(ShuPeriod::class, 'shu_period_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}

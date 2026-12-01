<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShuPeriod extends Model
{
    protected $fillable = [
        'tahun', 'pendapatan', 'biaya', 'shu_bersih', 'persen_jasa_modal', 'persen_jasa_usaha',
        'persen_cadangan', 'persen_lainnya', 'total_jasa_modal', 'total_jasa_usaha', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'persen_jasa_modal' => 'float',
            'persen_jasa_usaha' => 'float',
            'persen_cadangan' => 'float',
            'persen_lainnya' => 'float',
        ];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ShuAllocation::class);
    }
}

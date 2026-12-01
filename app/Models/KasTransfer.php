<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pindah buku antar akun kas (mis. setor tunai ke bank). Tidak mengubah total kas. */
class KasTransfer extends Model
{
    protected $fillable = ['dari_id', 'ke_id', 'jumlah', 'tanggal', 'keterangan', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'jumlah' => 'integer'];
    }

    public function dari(): BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'dari_id');
    }

    public function ke(): BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'ke_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

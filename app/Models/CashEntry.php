<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashEntry extends Model
{
    public const KATEGORI = [
        'pendapatan_lain' => ['masuk', 'Pendapatan Lain-lain'],
        'modal' => ['masuk', 'Modal / Hibah / Donasi'],
        'biaya_operasional' => ['keluar', 'Biaya Operasional'],
        'pembagian_shu' => ['keluar', 'Pembagian SHU'],
        'lainnya_masuk' => ['masuk', 'Lainnya (Masuk)'],
        'lainnya_keluar' => ['keluar', 'Lainnya (Keluar)'],
    ];

    protected $fillable = ['tipe', 'kategori', 'jumlah', 'tanggal', 'keterangan', 'created_by', 'kas_account_id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'jumlah' => 'integer'];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI[$this->kategori][1] ?? $this->kategori;
    }

    public function kas(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'kas_account_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    public const STATUS = [
        'pengajuan' => 'Menunggu Persetujuan',
        'aktif' => 'Berjalan',
        'lunas' => 'Lunas',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'member_id', 'no_pinjaman', 'pokok', 'bunga_persen', 'tenor', 'biaya_admin', 'tujuan', 'status',
        'tanggal_pengajuan', 'tanggal_cair', 'tanggal_lunas', 'catatan', 'diajukan_oleh', 'diproses_oleh', 'kas_account_id',
    ];

    protected function casts(): array
    {
        return [
            'pokok' => 'integer',
            'biaya_admin' => 'integer',
            'tenor' => 'integer',
            'bunga_persen' => 'float',
            'tanggal_pengajuan' => 'date',
            'tanggal_cair' => 'date',
            'tanggal_lunas' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('angsuran_ke');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Bunga flat per bulan dalam rupiah. */
    public function bungaPerBulan(): int
    {
        return (int) round($this->pokok * $this->bunga_persen / 100);
    }

    public function totalKewajiban(): int
    {
        return $this->pokok + $this->bungaPerBulan() * $this->tenor;
    }

    public function sisaPokok(): int
    {
        return (int) $this->installments->whereNull('tanggal_bayar')->sum('pokok');
    }

    public function sisaTagihan(): int
    {
        return (int) $this->installments->whereNull('tanggal_bayar')->sum(fn ($i) => $i->pokok + $i->bunga);
    }

    public function angsuranBerikutnya(): ?Installment
    {
        return $this->installments->whereNull('tanggal_bayar')->sortBy('angsuran_ke')->first();
    }

    public function kas(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'kas_account_id');
    }
}

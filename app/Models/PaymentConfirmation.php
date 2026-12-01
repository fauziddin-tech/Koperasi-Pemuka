<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentConfirmation extends Model
{
    public const STATUS = ['menunggu' => 'Menunggu Pengecekan', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'];

    protected $fillable = [
        'member_id', 'loan_id', 'jenis', 'jumlah_angsuran', 'jumlah_tagihan', 'jumlah_transfer', 'tanggal_transfer',
        'rekening_tujuan', 'bank_pengirim', 'nama_pengirim', 'catatan', 'bukti_path', 'status', 'alasan_tolak',
        'denda', 'diproses_oleh', 'diproses_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transfer' => 'date',
            'diproses_at' => 'datetime',
            'jumlah_tagihan' => 'integer',
            'jumlah_transfer' => 'integer',
            'jumlah_angsuran' => 'integer',
            'denda' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function buktiFullPath(): string
    {
        return storage_path('app/private/'.$this->bukti_path);
    }

    public function buktiIsPdf(): bool
    {
        return str_ends_with(strtolower($this->bukti_path), '.pdf');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Daftar rekening koperasi dari Pengaturan: [['bank'=>..,'nomor'=>..,'nama'=>..], ...] */
    public static function rekeningKoperasi(): array
    {
        $list = json_decode((string) Setting::get('rekening'), true);

        return array_values(array_filter(is_array($list) ? $list : [], fn ($r) => ! empty($r['bank']) && ! empty($r['nomor'])));
    }

    public static function rekeningLabel(array $r): string
    {
        return trim($r['bank'].' '.$r['nomor'].(! empty($r['nama']) ? ' a.n. '.$r['nama'] : ''));
    }
}

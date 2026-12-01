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

    /** Rekening koperasi untuk pembayaran transfer: [['id'=>..,'bank'=>..,'nomor'=>..,'nama'=>..], ...] */
    public static function rekeningKoperasi(): array
    {
        return KasAccount::aktif()->where('jenis', 'bank')->where('tampil_transfer', true)->orderBy('urutan')->orderBy('id')->get()
            ->map(fn ($a) => ['id' => $a->id, 'bank' => $a->bank ?: $a->nama, 'nomor' => (string) $a->nomor, 'nama' => (string) $a->atas_nama])
            ->filter(fn ($r) => $r['nomor'] !== '')->values()->all();
    }

    /** Akun bank yang dituju anggota (dicocokkan dari label rekening), fallback bank pertama. */
    public function kasTujuanId(): int
    {
        foreach (self::rekeningKoperasi() as $r) {
            if (self::rekeningLabel($r) === $this->rekening_tujuan) {
                return $r['id'];
            }
        }

        return KasAccount::aktif()->where('jenis', 'bank')->orderBy('urutan')->orderBy('id')->value('id') ?? KasAccount::tunaiId();
    }

    public static function rekeningLabel(array $r): string
    {
        return trim($r['bank'].' '.$r['nomor'].(! empty($r['nama']) ? ' a.n. '.$r['nama'] : ''));
    }
}

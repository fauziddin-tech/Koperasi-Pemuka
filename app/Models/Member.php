<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'no_anggota', 'nama', 'nik', 'blok', 'no_rumah', 'no_hp',
        'alamat', 'tanggal_masuk', 'tanggal_keluar', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function savings(): HasMany
    {
        return $this->hasMany(Saving::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', 'aktif');
    }

    public function rumah(): string
    {
        return trim(($this->blok ? 'Blok '.$this->blok : '').' '.($this->no_rumah ? 'No. '.$this->no_rumah : '')) ?: '-';
    }

    /** Saldo per jenis simpanan: ['pokok' => .., 'wajib' => .., 'sukarela' => .., 'total' => ..] */
    public function saldoSimpanan(?string $sampai = null): array
    {
        $rows = $this->savings()
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->selectRaw("jenis, SUM(CASE WHEN tipe = 'setor' THEN jumlah ELSE 0 END) - SUM(CASE WHEN tipe = 'tarik' THEN jumlah ELSE 0 END) AS saldo")
            ->groupBy('jenis')
            ->pluck('saldo', 'jenis');

        $saldo = [];
        foreach (Saving::JENIS as $jenis => $label) {
            $saldo[$jenis] = (int) ($rows[$jenis] ?? 0);
        }
        $saldo['total'] = array_sum($saldo);

        return $saldo;
    }

    public static function nomorBerikutnya(): string
    {
        $last = static::query()->where('no_anggota', 'like', 'KP-%')->orderByDesc('no_anggota')->value('no_anggota');
        $n = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'KP-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}

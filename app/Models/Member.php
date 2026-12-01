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
        'alamat', 'foto_path', 'tanggal_masuk', 'tanggal_keluar', 'status',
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

    public function fotoFullPath(): ?string
    {
        return $this->foto_path ? storage_path('app/private/'.$this->foto_path) : null;
    }

    public function hasFoto(): bool
    {
        return $this->foto_path && is_file($this->fotoFullPath());
    }

    /** URL foto untuk pengguna yang login (pengurus / anggota ybs). */
    public function fotoUrl(): ?string
    {
        return $this->hasFoto() ? route('foto.show', ['member' => $this->id, 'v' => substr(md5($this->foto_path), 0, 8)]) : null;
    }

    /** Inisial untuk pengganti foto, mis. "Ahmad Fauzi" -> "AF". */
    public function inisial(): string
    {
        $parts = preg_split('/\s+/', trim($this->nama)) ?: [];

        return strtoupper(mb_substr($parts[0] ?? '?', 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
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

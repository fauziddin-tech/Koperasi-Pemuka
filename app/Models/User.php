<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Admin / Ketua',
        'bendahara' => 'Bendahara / Petugas',
        'anggota' => 'Anggota',
    ];

    protected $fillable = ['name', 'username', 'email', 'role', 'is_active', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'anggota', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Pengurus = admin atau bendahara (boleh mengelola transaksi). */
    public function isPengurus(): bool
    {
        return in_array($this->role, ['admin', 'bendahara'], true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}

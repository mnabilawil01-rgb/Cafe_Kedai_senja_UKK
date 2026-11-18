<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements FilamentUser, HasName
{
    use HasApiTokens;

    protected $fillable = [
        'username', 'no_hp', 'password', 'role', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function getFilamentName(): string
    {
        return $this->username ?? $this->no_hp ?? '';
    }

    // Satu panel ('admin'): hanya manajer dan kasir yang boleh masuk.
    // Pembatasan menu per peran ada di tiap Resource (canViewAny).
    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['manajer', 'kasir']);
    }

    public function pesananSebagaiKasir()
    {
        return $this->hasMany(Pesanan::class, 'kasir_id');
    }

    public function pesananSebagaiPelanggan()
    {
        return $this->hasMany(Pesanan::class, 'pelanggan_id');
    }

    public function stokMasuk()
    {
        return $this->hasMany(StokMasuk::class);
    }
}
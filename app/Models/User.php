<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'username', 'phone', 'password', 'role_id', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password'      => 'hashed',
            'is_active'     => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function pacProfile()
    {
        return $this->hasOne(PacProfile::class);
    }

    public function stokisProfile()
    {
        return $this->hasOne(StokisProfile::class);
    }

    public function warehouse()
    {
        return $this->hasOne(Warehouse::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function hasRole(string $name): bool
    {
        return $this->role?->name === $name;
    }

    public function isAdmin(): bool  { return $this->hasRole('admin'); }
    public function isOwner(): bool  { return $this->hasRole('owner'); }
    public function isStokis(): bool { return $this->hasRole('stokis'); }
    public function isPac(): bool    { return $this->hasRole('pac'); }

    /** Halaman beranda dashboard sesuai role. */
    public function homeRoute(): string
    {
        return match ($this->role?->name) {
            'admin'  => route('admin.dashboard'),
            'owner'  => route('owner.dashboard'),
            'stokis' => route('stokis.dashboard'),
            'pac'    => route('pac.dashboard'),
            default  => route('home'),
        };
    }
}

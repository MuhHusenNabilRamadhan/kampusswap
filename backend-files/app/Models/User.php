<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'prodi', 'whatsapp', 'angkatan', 'fakultas',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'angkatan'          => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /** Laporan yang diterima sebagai penjual (tidak ikut reset). */
    public function reportsReceived(): HasMany
    {
        return $this->hasMany(Report::class, 'seller_id');
    }

    public function getFakultasNameAttribute(): ?string
    {
        return $this->fakultas ? config("campus.faculties.{$this->fakultas}") : null;
    }
}

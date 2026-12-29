<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    // Trait autentikasi API, factory dan notifikasi
    use HasApiTokens, HasFactory, Notifiable;

    // Atribut yang dapat diisi secara massal
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // Atribut yang disembunyikan dari response
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Konversi tipe data atribut
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relasi pengguna dengan pendapatan
    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    // Relasi pengguna dengan pengeluaran
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    // Relasi pengguna dengan kendaraan
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    // Relasi pengguna dengan preferensi notifikasi
    public function notificationSetting(): HasOne
    {
        return $this->hasOne(NotificationSetting::class);
    }
}

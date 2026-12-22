<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    // Mengaktifkan autentikasi menggunakan token API
    use HasApiTokens, HasFactory, Notifiable;

    // Field yang dapat diisi melalui aplikasi
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // Menyembunyikan data sensitif dari response API
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Mengatur tipe data atribut pengguna
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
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
}

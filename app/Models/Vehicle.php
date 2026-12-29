<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    // Atribut kendaraan yang dapat diisi
    protected $fillable = [
        'brand',
        'model',
        'plate_number',
        'production_year',
    ];

    // Konversi tahun produksi
    protected function casts(): array
    {
        return [
            'production_year' => 'integer',
        ];
    }

    // Relasi kendaraan dengan pemiliknya
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi kendaraan dengan jadwal servis
    public function serviceReminders(): HasMany
    {
        return $this->hasMany(ServiceReminder::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceReminder extends Model
{
    use HasFactory;

    // Atribut jadwal servis yang dapat diisi
    protected $fillable = [
        'service_type',
        'last_service_date',
        'interval_months',
        'notes',
    ];

    // Konversi interval dan tanggal servis
    protected function casts(): array
    {
        return [
            'last_service_date' => 'date:Y-m-d',
            'interval_months' => 'integer',
            'next_service_date' => 'date:Y-m-d',
        ];
    }

    // Relasi jadwal servis dengan kendaraan
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    // Relasi jadwal servis dengan riwayat servis
    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }
}

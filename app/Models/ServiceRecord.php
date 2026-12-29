<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRecord extends Model
{
    use HasFactory;

    // Atribut riwayat servis yang dapat diisi
    protected $fillable = [
        'service_date',
        'notes',
    ];

    // Konversi tanggal riwayat servis
    protected function casts(): array
    {
        return [
            'service_date' => 'date:Y-m-d',
        ];
    }

    // Relasi riwayat dengan jadwal servis
    public function serviceReminder(): BelongsTo
    {
        return $this->belongsTo(ServiceReminder::class);
    }
}

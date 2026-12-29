<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationSetting extends Model
{
    use HasFactory;

    // Atribut preferensi notifikasi
    protected $fillable = [
        'service_reminder_enabled',
        'remind_before_days',
    ];

    // Nilai awal preferensi notifikasi
    protected $attributes = [
        'service_reminder_enabled' => true,
        'remind_before_days' => 7,
    ];

    // Konversi status dan interval notifikasi
    protected function casts(): array
    {
        return [
            'service_reminder_enabled' => 'boolean',
            'remind_before_days' => 'integer',
        ];
    }

    // Relasi pengaturan notifikasi dengan pengguna
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

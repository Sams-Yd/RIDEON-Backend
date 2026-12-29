<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    use HasFactory;

    // Atribut pendapatan yang dapat diisi
    protected $fillable = [
        'platform',
        'order_amount',
        'tip_amount',
        'income_date',
        'description',
    ];

    // Nilai awal tip customer
    protected $attributes = [
        'tip_amount' => '0.00',
    ];

    // Konversi nominal dan tanggal pendapatan
    protected function casts(): array
    {
        return [
            'order_amount' => 'decimal:2',
            'tip_amount' => 'decimal:2',
            'income_date' => 'date:Y-m-d',
        ];
    }

    // Relasi pendapatan dengan pemiliknya
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

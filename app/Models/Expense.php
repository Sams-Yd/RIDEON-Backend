<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    // Atribut pengeluaran yang dapat diisi
    protected $fillable = [
        'category_id',
        'amount',
        'expense_date',
        'description',
    ];

    // Konversi nominal dan tanggal pengeluaran
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date:Y-m-d',
        ];
    }

    // Relasi pengeluaran dengan pemiliknya
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi pengeluaran dengan kategori
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }
}

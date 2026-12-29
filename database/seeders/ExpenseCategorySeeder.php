<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        // Menyediakan kategori pengeluaran tanpa duplikasi
        $categories = [
            ['name' => 'Bensin', 'slug' => 'fuel'],
            ['name' => 'Makan', 'slug' => 'food'],
            ['name' => 'Parkir', 'slug' => 'parking'],
            ['name' => 'Servis', 'slug' => 'maintenance'],
            ['name' => 'Internet', 'slug' => 'internet'],
            ['name' => 'Lainnya', 'slug' => 'other'],
        ];

        ExpenseCategory::query()->upsert(
            $categories,
            ['slug'],
            ['name']
        );
    }
}

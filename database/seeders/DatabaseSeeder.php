<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Menjalankan seeder master data
        $this->call([
            ExpenseCategorySeeder::class,
        ]);
    }
}

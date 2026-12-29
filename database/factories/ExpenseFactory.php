<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    // Data contoh untuk kebutuhan pengujian
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => ExpenseCategory::factory(),
            'amount' => fake()->numberBetween(5000, 100000).'.00',
            'expense_date' => now('Asia/Jakarta')->toDateString(),
            'description' => fake()->optional()->sentence(),
        ];
    }
}

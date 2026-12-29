<?php

namespace Database\Factories;

use App\Models\Income;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Income>
 */
class IncomeFactory extends Factory
{
    // Data contoh untuk kebutuhan pengujian
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'platform' => fake()->randomElement([
                'gojek',
                'grab',
                'shopeefood',
                'maxim',
                'other',
            ]),
            'order_amount' => fake()->numberBetween(10000, 250000).'.00',
            'tip_amount' => fake()->numberBetween(0, 20000).'.00',
            'income_date' => now('Asia/Jakarta')->toDateString(),
            'description' => fake()->optional()->sentence(),
        ];
    }
}

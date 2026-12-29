<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    // Data contoh untuk kebutuhan pengujian
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'brand' => fake()->randomElement(['Honda', 'Yamaha', 'Suzuki']),
            'model' => 'Motor',
            'plate_number' => fake()->unique()->bothify('D #### ???'),
            'production_year' => fake()->numberBetween(2000, now()->year),
        ];
    }
}

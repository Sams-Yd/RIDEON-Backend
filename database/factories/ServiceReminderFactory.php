<?php

namespace Database\Factories;

use App\Models\ServiceReminder;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceReminder>
 */
class ServiceReminderFactory extends Factory
{
    // Data contoh untuk kebutuhan pengujian
    public function definition(): array
    {
        $lastService = now('Asia/Jakarta')->subMonthNoOverflow();
        $interval = fake()->numberBetween(1, 6);

        return [
            'vehicle_id' => Vehicle::factory(),
            'service_type' => fake()->randomElement([
                'Ganti oli',
                'Servis rutin',
                'Pemeriksaan rem',
            ]),
            'last_service_date' => $lastService->toDateString(),
            'interval_months' => $interval,
            'next_service_date' => $lastService
                ->copy()
                ->addMonthsNoOverflow($interval)
                ->toDateString(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

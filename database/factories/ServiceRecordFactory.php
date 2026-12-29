<?php

namespace Database\Factories;

use App\Models\ServiceRecord;
use App\Models\ServiceReminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRecord>
 */
class ServiceRecordFactory extends Factory
{
    // Data contoh untuk kebutuhan pengujian
    public function definition(): array
    {
        return [
            'service_reminder_id' => ServiceReminder::factory(),
            'service_date' => now('Asia/Jakarta')->toDateString(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

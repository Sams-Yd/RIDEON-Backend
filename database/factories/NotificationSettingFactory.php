<?php

namespace Database\Factories;

use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationSetting>
 */
class NotificationSettingFactory extends Factory
{
    // Data contoh untuk kebutuhan pengujian
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'service_reminder_enabled' => true,
            'remind_before_days' => 7,
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationSettingController extends Controller
{
    // Mengembalikan default tanpa membuat data baru
    public function show(Request $request): JsonResponse
    {
        $setting = $request->user()->notificationSetting()->first();

        return ApiResponse::success(data: [
            'service_reminder_enabled' => $setting?->service_reminder_enabled ?? true,
            'remind_before_days' => $setting?->remind_before_days ?? 7,
        ]);
    }

    // Menyimpan preferensi pengingat per pengguna
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['prohibited'],
            'service_reminder_enabled' => ['required', 'boolean'],
            'remind_before_days' => ['required', 'integer', 'between:0,30'],
        ]);

        $setting = $request->user()->notificationSetting()->updateOrCreate([], $data);

        return ApiResponse::success(data: [
            'service_reminder_enabled' => $setting->service_reminder_enabled,
            'remind_before_days' => $setting->remind_before_days,
        ], message: 'Pengaturan notifikasi berhasil diperbarui');
    }
}

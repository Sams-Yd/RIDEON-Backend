<?php

use App\Http\Controllers\Api\V1\NotificationSettingController;
use App\Http\Controllers\Api\V1\ServiceReminderController;
use App\Http\Controllers\Api\V1\VehicleController;
use Illuminate\Support\Facades\Route;

// Melindungi modul kendaraan dan servis dengan Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('vehicles', [VehicleController::class, 'index']);
    Route::post('vehicles', [VehicleController::class, 'store']);
    Route::get('vehicles/{id}', [VehicleController::class, 'show'])->whereNumber('id');
    Route::put('vehicles/{id}', [VehicleController::class, 'update'])->whereNumber('id');
    Route::delete('vehicles/{id}', [VehicleController::class, 'destroy'])->whereNumber('id');

    Route::get('service-reminders', [ServiceReminderController::class, 'index']);
    Route::post('service-reminders', [ServiceReminderController::class, 'store']);
    Route::get('service-reminders/{id}', [ServiceReminderController::class, 'show'])->whereNumber('id');
    Route::put('service-reminders/{id}', [ServiceReminderController::class, 'update'])->whereNumber('id');
    Route::delete('service-reminders/{id}', [ServiceReminderController::class, 'destroy'])->whereNumber('id');
    Route::post('service-reminders/{id}/complete', [ServiceReminderController::class, 'complete'])->whereNumber('id');
    Route::get('service-reminders/{id}/history', [ServiceReminderController::class, 'history'])->whereNumber('id');

    Route::get('settings/notifications', [NotificationSettingController::class, 'show']);
    Route::put('settings/notifications', [NotificationSettingController::class, 'update']);
});

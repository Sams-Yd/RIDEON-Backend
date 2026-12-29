<?php

namespace App\Services;

use App\Models\ServiceReminder;
use App\Models\User;
use Carbon\CarbonImmutable;

class ServiceSchedule
{
    // Menggunakan tanggal kalender WIB
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::today('Asia/Jakarta');
    }

    // Menghitung jadwal tanpa overflow akhir bulan
    public static function nextDate(string $date, int $months): string
    {
        return CarbonImmutable::parse($date, 'Asia/Jakarta')
            ->addMonthsNoOverflow($months)
            ->toDateString();
    }

    // Mengambil batas pengingat pengguna
    public static function threshold(User $user): int
    {
        return (int) ($user->notificationSetting()->value('remind_before_days') ?? 7);
    }

    // Menyusun data pengingat untuk API dan dashboard
    public static function transform(ServiceReminder $reminder, int $threshold): array
    {
        $next = CarbonImmutable::parse(
            $reminder->next_service_date->format('Y-m-d'),
            'Asia/Jakarta'
        );

        $days = (int) self::today()->diffInDays($next, false);

        $status = match (true) {
            $days < 0 => 'overdue',
            $days === 0 => 'due_today',
            $days <= $threshold => 'due_soon',
            default => 'upcoming',
        };

        return [
            'id' => $reminder->id,
            'vehicle_id' => $reminder->vehicle_id,
            'service_type' => $reminder->service_type,
            'last_service_date' => $reminder->last_service_date->format('Y-m-d'),
            'interval_months' => $reminder->interval_months,
            'notes' => $reminder->notes,
            'next_service_date' => $next->toDateString(),
            'days_remaining' => $days,
            'status' => $status,
        ];
    }
}

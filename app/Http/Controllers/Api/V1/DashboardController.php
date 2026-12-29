<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ServiceReminder;
use App\Services\FinancialReportService;
use App\Services\ServiceSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    // Menampilkan ringkasan dashboard driver
    public function index(
        Request $request,
        FinancialReportService $service
    ): JsonResponse {
        $today = ServiceSchedule::today();

        if ($request->hasAny(['start_date', 'end_date'])) {
            $filters = $request->validate([
                'start_date' => ['required', 'date_format:Y-m-d'],
                'end_date' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:start_date',
                ],
            ]);

            $start = CarbonImmutable::parse(
                $filters['start_date'], 'Asia/Jakarta'
            );

            $end = CarbonImmutable::parse(
                $filters['end_date'], 'Asia/Jakarta'
            );
        } else {
            $start = $today;
            $end = $today;
        }

        // Membatasi rentang agar response tetap ringan
        if ($start->diffInDays($end) > 365) {
            throw ValidationException::withMessages([
                'end_date' => ['Rentang tanggal maksimal 366 hari.'],
            ]);
        }

        $user = $request->user();

        $report = $service->calculate($user, $start, $end);

        // Grafik tujuh hari terakhir
        $weekly = $service->calculate(
            $user,
            $end->subDays(6),
            $end
        );

        // Mengambil jadwal servis terdekat milik pengguna
        $nextService = ServiceReminder::query()
            ->whereHas('vehicle', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->orderBy('next_service_date')
            ->orderBy('id')
            ->first();

        return ApiResponse::success(data: array_merge(
            [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            $report['summary'],
            [
                'weekly_series' => $weekly['series'],
                'recent_transactions' => $service->recentTransactions(
                    $user, $start, $end
                ),
                'next_service' => $nextService
                    ? ServiceSchedule::transform(
                        $nextService,
                        ServiceSchedule::threshold($user)
                    )
                    : null,
            ]
        ));
    }
}

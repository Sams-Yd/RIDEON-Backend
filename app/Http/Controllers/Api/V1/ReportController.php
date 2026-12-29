<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\FinancialReportService;
use App\Services\ServiceSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    // Menampilkan laporan keuangan berdasarkan periode
    public function index(
        Request $request,
        FinancialReportService $service
    ): JsonResponse {
        $validated = $request->validate([
            'period' => [
                'required',
                Rule::in(['daily', 'weekly', 'monthly', 'custom']),
            ],
        ]);

        $period = $validated['period'];

        if ($period === 'custom') {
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
            $filters = $request->validate([
                'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            ]);

            $date = isset($filters['date'])
                ? CarbonImmutable::parse($filters['date'], 'Asia/Jakarta')
                : ServiceSchedule::today();

            // Menentukan periode tanggal laporan
            [$start, $end] = match ($period) {
                'daily' => [$date, $date],
                'weekly' => [
                    $date->startOfWeek(CarbonImmutable::MONDAY),
                    $date->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay(),
                ],
                'monthly' => [
                    $date->startOfMonth(),
                    $date->endOfMonth()->startOfDay(),
                ],
            };
        }

        // Membatasi jumlah data grafik harian
        if ($start->diffInDays($end) > 365) {
            throw ValidationException::withMessages([
                'end_date' => ['Rentang tanggal maksimal 366 hari.'],
            ]);
        }

        $report = $service->calculate(
            $request->user(), $start, $end
        );

        return ApiResponse::success(data: array_merge(
            [
                'period' => $period,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            $report['summary'],
            [
                'series' => $report['series'],
            ]
        ));
    }
}

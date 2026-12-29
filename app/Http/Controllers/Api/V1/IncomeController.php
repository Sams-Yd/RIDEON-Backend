<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiPagination;
use App\Helpers\ApiResponse;
use App\Helpers\Money;
use App\Http\Controllers\Controller;
use App\Models\Income;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IncomeController extends Controller
{
    private const PLATFORMS = [
        'gojek',
        'grab',
        'shopeefood',
        'maxim',
        'other',
    ];

    // Menampilkan pendapatan milik pengguna
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'platform' => ['sometimes', Rule::in(self::PLATFORMS)],
            'start_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'end_date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
                Rule::when(
                    $request->filled('start_date'),
                    ['after_or_equal:start_date']
                ),
            ],
        ]);

        $query = $request->user()->incomes();

        if (isset($filters['platform'])) {
            $query->where('platform', $filters['platform']);
        }

        if (isset($filters['start_date'])) {
            $query->where('income_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('income_date', '<=', $filters['end_date']);
        }

        $paginator = $query
            ->orderByDesc('income_date')
            ->orderByDesc('id')
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 20),
                page: (int) ($filters['page'] ?? 1)
            );

        return ApiPagination::response(
            $paginator,
            fn (Income $income) => $this->transform($income)
        );
    }

    // Menyimpan pendapatan dan tip customer
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateIncome($request);

        $validated['tip_amount'] ??= '0.00';

        $income = $request->user()
            ->incomes()
            ->create($validated);

        return ApiResponse::success(
            data: $this->transform($income),
            message: 'Pendapatan berhasil ditambahkan',
            statusCode: 201
        );
    }

    // Menampilkan detail pendapatan
    public function show(Request $request, string $id): JsonResponse
    {
        $income = $request->user()->incomes()->findOrFail($id);

        return ApiResponse::success(
            data: $this->transform($income)
        );
    }

    // Memperbarui pendapatan
    public function update(Request $request, string $id): JsonResponse
    {
        $income = $request->user()->incomes()->findOrFail($id);

        $income->update($this->validateIncome($request));

        return ApiResponse::success(
            data: $this->transform($income->refresh()),
            message: 'Pendapatan berhasil diperbarui'
        );
    }

    // Menghapus pendapatan
    public function destroy(Request $request, string $id): JsonResponse
    {
        $income = $request->user()->incomes()->findOrFail($id);

        $income->delete();

        return ApiResponse::success(
            data: null,
            message: 'Pendapatan berhasil dihapus'
        );
    }

    // Memvalidasi nominal, platform dan tanggal
    private function validateIncome(Request $request): array
    {
        return $request->validate([
            'user_id' => ['prohibited'],
            'platform' => ['required', Rule::in(self::PLATFORMS)],
            'order_amount' => [
                'required',
                'string',
                'regex:/\A(?!0+\.00\z)[0-9]{1,13}\.[0-9]{2}\z/',
            ],
            'tip_amount' => [
                'sometimes',
                'required',
                'string',
                'regex:/\A[0-9]{1,13}\.[0-9]{2}\z/',
            ],
            'income_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
    }

    // Menyusun response sesuai kontrak frontend
    private function transform(Income $income): array
    {
        return [
            'id' => $income->id,
            'platform' => $income->platform,
            'order_amount' => $income->order_amount,
            'tip_amount' => $income->tip_amount,
            'income_date' => $income->income_date->format('Y-m-d'),
            'description' => $income->description,
            'total_amount' => Money::add(
                $income->order_amount,
                $income->tip_amount
            ),
        ];
    }
}

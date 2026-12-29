<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiPagination;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    // Menampilkan kategori pengeluaran global
    public function categories(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $paginator = ExpenseCategory::query()
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 20),
                page: (int) ($filters['page'] ?? 1)
            );

        return ApiPagination::response(
            $paginator,
            fn (ExpenseCategory $category) => $this->transformCategory($category)
        );
    }

    // Menampilkan pengeluaran milik pengguna
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'category_id' => ['sometimes', 'integer', 'min:1'],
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

        $query = $request->user()->expenses()->with('category');

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['start_date'])) {
            $query->where('expense_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('expense_date', '<=', $filters['end_date']);
        }

        $paginator = $query
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 20),
                page: (int) ($filters['page'] ?? 1)
            );

        return ApiPagination::response(
            $paginator,
            fn (Expense $expense) => $this->transform($expense)
        );
    }

    // Menambahkan pengeluaran
    public function store(Request $request): JsonResponse
    {
        $expense = $request->user()
            ->expenses()
            ->create($this->validateExpense($request));

        return ApiResponse::success(
            data: $this->transform($expense->load('category')),
            message: 'Pengeluaran berhasil ditambahkan',
            statusCode: 201
        );
    }

    // Menampilkan detail pengeluaran
    public function show(Request $request, string $id): JsonResponse
    {
        $expense = $request->user()
            ->expenses()
            ->with('category')
            ->findOrFail($id);

        return ApiResponse::success(
            data: $this->transform($expense)
        );
    }

    // Memperbarui pengeluaran
    public function update(Request $request, string $id): JsonResponse
    {
        $expense = $request->user()->expenses()->findOrFail($id);

        $expense->update($this->validateExpense($request));

        return ApiResponse::success(
            data: $this->transform($expense->refresh()->load('category')),
            message: 'Pengeluaran berhasil diperbarui'
        );
    }

    // Menghapus pengeluaran
    public function destroy(Request $request, string $id): JsonResponse
    {
        $expense = $request->user()->expenses()->findOrFail($id);

        $expense->delete();

        return ApiResponse::success(
            data: null,
            message: 'Pengeluaran berhasil dihapus'
        );
    }

    // Memvalidasi kategori dan nominal pengeluaran
    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'user_id' => ['prohibited'],
            'category_id' => [
                'required',
                'integer',
                'exists:expense_categories,id',
            ],
            'amount' => [
                'required',
                'string',
                'regex:/\A(?!0+\.00\z)[0-9]{1,13}\.[0-9]{2}\z/',
            ],
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
    }

    // Menyusun response pengeluaran
    private function transform(Expense $expense): array
    {
        return [
            'id' => $expense->id,
            'category_id' => $expense->category_id,
            'amount' => $expense->amount,
            'expense_date' => $expense->expense_date->format('Y-m-d'),
            'description' => $expense->description,
            'category' => $this->transformCategory($expense->category),
        ];
    }

    // Menyusun response kategori
    private function transformCategory(ExpenseCategory $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
        ];
    }
}

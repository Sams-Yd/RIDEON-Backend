<?php

use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\IncomeController;
use Illuminate\Support\Facades\Route;

// Membatasi akses transaksi menggunakan Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('incomes', [IncomeController::class, 'index']);
    Route::post('incomes', [IncomeController::class, 'store']);
    Route::get('incomes/{id}', [IncomeController::class, 'show'])->whereNumber('id');
    Route::put('incomes/{id}', [IncomeController::class, 'update'])->whereNumber('id');
    Route::delete('incomes/{id}', [IncomeController::class, 'destroy'])->whereNumber('id');

    Route::get('expense-categories', [ExpenseController::class, 'categories']);
    Route::get('expenses', [ExpenseController::class, 'index']);
    Route::post('expenses', [ExpenseController::class, 'store']);
    Route::get('expenses/{id}', [ExpenseController::class, 'show'])->whereNumber('id');
    Route::put('expenses/{id}', [ExpenseController::class, 'update'])->whereNumber('id');
    Route::delete('expenses/{id}', [ExpenseController::class, 'destroy'])->whereNumber('id');
});

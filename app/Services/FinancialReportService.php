<?php

namespace App\Services;

use App\Helpers\Money;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;

class FinancialReportService
{
    // Menyiapkan nilai awal laporan
    private function emptyAmounts(): array
    {
        return [
            'order' => BigDecimal::of('0.00'),
            'tip' => BigDecimal::of('0.00'),
            'expense' => BigDecimal::of('0.00'),
        ];
    }

    // Menjumlahkan seluruh transaksi pengguna secara presisi
    public function calculate(
        User $user,
        CarbonImmutable $start,
        CarbonImmutable $end
    ): array {
        $totals = $this->emptyAmounts();
        $daily = [];

        $incomes = $user->incomes()
            ->whereBetween('income_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->lazyById(500);

        foreach ($incomes as $income) {
            $date = $income->income_date->format('Y-m-d');
            $daily[$date] ??= $this->emptyAmounts();

            $totals['order'] = $totals['order']->plus(
                $income->order_amount
            );

            $totals['tip'] = $totals['tip']->plus(
                $income->tip_amount
            );

            $daily[$date]['order'] = $daily[$date]['order']->plus(
                $income->order_amount
            );

            $daily[$date]['tip'] = $daily[$date]['tip']->plus(
                $income->tip_amount
            );
        }

        $expenses = $user->expenses()
            ->whereBetween('expense_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->lazyById(500);

        foreach ($expenses as $expense) {
            $date = $expense->expense_date->format('Y-m-d');
            $daily[$date] ??= $this->emptyAmounts();

            $totals['expense'] = $totals['expense']->plus(
                $expense->amount
            );

            $daily[$date]['expense'] = $daily[$date]['expense']->plus(
                $expense->amount
            );
        }

        // Melengkapi tanggal tanpa transaksi
        $series = [];

        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $key = $date->toDateString();

            $amounts = $daily[$key] ?? $this->emptyAmounts();

            $summary = $this->formatSummary($amounts);

            $series[] = [
                'date' => $key,
                'total_income' => $summary['total_income'],
                'total_expense' => $summary['total_expense'],
                'net_income' => $summary['net_income'],
            ];
        }

        return [
            'summary' => $this->formatSummary($totals),
            'series' => $series,
        ];
    }

    // Menghitung total pemasukan dan pendapatan bersih
    private function formatSummary(array $amounts): array
    {
        $income = $amounts['order']->plus($amounts['tip']);

        $netIncome = $income->minus($amounts['expense']);

        return [
            'total_order_income' => (string) $amounts['order']->toScale(2),
            'total_tip' => (string) $amounts['tip']->toScale(2),
            'total_income' => (string) $income->toScale(2),
            'total_expense' => (string) $amounts['expense']->toScale(2),
            'net_income' => (string) $netIncome->toScale(2),
        ];
    }

    // Mengambil lima transaksi terbaru pengguna
    public function recentTransactions(
        User $user,
        CarbonImmutable $start,
        CarbonImmutable $end
    ): array {
        $incomes = $user->incomes()
            ->whereBetween('income_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->orderByDesc('income_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($income) => [
                'id' => $income->id,
                'type' => 'income',
                'date' => $income->income_date->format('Y-m-d'),
                'amount' => Money::add(
                    $income->order_amount,
                    $income->tip_amount
                ),
                'description' => $income->description,
            ])
            ->all();

        $expenses = $user->expenses()
            ->whereBetween('expense_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($expense) => [
                'id' => $expense->id,
                'type' => 'expense',
                'date' => $expense->expense_date->format('Y-m-d'),
                'amount' => $expense->amount,
                'description' => $expense->description,
            ])
            ->all();

        $transactions = array_merge($incomes, $expenses);

        usort($transactions, function ($first, $second) {
            return [
                $second['date'],
                $second['id'],
                $second['type'],
            ] <=> [
                $first['date'],
                $first['id'],
                $first['type'],
            ];
        });

        return array_slice($transactions, 0, 5);
    }
}

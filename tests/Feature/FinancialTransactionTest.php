<?php

namespace Tests\Feature;

use App\Helpers\Money;
use App\Models\ExpenseCategory;
use App\Models\User;
use Database\Seeders\ExpenseCategorySeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinancialTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mengisolasi database pengujian
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.foreign_key_constraints' => true,
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);

        DB::purge('sqlite');

        $this->assertSame(
            ':memory:',
            DB::connection('sqlite')->getDatabaseName()
        );

        $this->assertSame(
            '',
            DB::connection('sqlite')->selectOne(
                'PRAGMA database_list'
            )->file
        );

        $this->artisan('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ])->assertExitCode(0);
    }

    // Menguji CRUD pendapatan dan perhitungan tip
    public function test_income_crud_and_tip_calculation(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $payload = [
            'platform' => 'gojek',
            'order_amount' => '150000.00',
            'tip_amount' => '15000.00',
            'income_date' => '2026-12-29',
            'description' => 'Pendapatan harian',
        ];

        $response = $this->postJson('/api/v1/incomes', $payload)
            ->assertCreated()
            ->assertJsonPath('data.total_amount', '165000.00');

        $id = $response->json('data.id');

        $this->getJson("/api/v1/incomes/{$id}")
            ->assertOk()
            ->assertJsonPath('data.tip_amount', '15000.00');

        $payload['tip_amount'] = '20000.00';

        $this->putJson("/api/v1/incomes/{$id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.total_amount', '170000.00');

        $this->deleteJson("/api/v1/incomes/{$id}")
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->getJson("/api/v1/incomes/{$id}")
            ->assertNotFound();
    }

    // Menguji tip default dan nominal tidak valid
    public function test_income_validation_and_default_tip(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $payload = [
            'platform' => 'grab',
            'order_amount' => '10000.00',
            'income_date' => '2026-12-29',
        ];

        $this->postJson('/api/v1/incomes', $payload)
            ->assertCreated()
            ->assertJsonPath('data.tip_amount', '0.00');

        foreach (['0.00', '-100.00', '10.123', '10000000000000.00', 10000] as $amount) {
            $this->postJson('/api/v1/incomes', array_replace($payload, [
                'order_amount' => $amount,
            ]))->assertUnprocessable();
        }

        $this->postJson('/api/v1/incomes', array_replace($payload, [
            'platform' => 'invalid',
            'tip_amount' => '-10.00',
        ]))->assertUnprocessable();
    }

    // Menguji kategori dan CRUD pengeluaran
    public function test_expense_category_and_crud(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->seed(ExpenseCategorySeeder::class);

        $this->getJson('/api/v1/expense-categories')
            ->assertOk()
            ->assertJsonPath('meta.total', 6);

        $category = ExpenseCategory::where('slug', 'fuel')->firstOrFail();

        $payload = [
            'category_id' => $category->id,
            'amount' => '35000.00',
            'expense_date' => '2026-12-29',
            'description' => 'Bensin',
        ];

        $response = $this->postJson('/api/v1/expenses', $payload)
            ->assertCreated()
            ->assertJsonPath('data.category.slug', 'fuel');

        $id = $response->json('data.id');

        $this->getJson("/api/v1/expenses/{$id}")
            ->assertOk();

        $payload['amount'] = '40000.00';

        $this->putJson("/api/v1/expenses/{$id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.amount', '40000.00');

        $this->deleteJson("/api/v1/expenses/{$id}")
            ->assertOk();

        $this->getJson("/api/v1/expenses/{$id}")
            ->assertNotFound();
    }

    // Menguji validasi pengeluaran
    public function test_expense_rejects_invalid_input(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/expenses', [
            'category_id' => 999999,
            'amount' => '-10000.00',
            'expense_date' => 'invalid',
        ])->assertUnprocessable()
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => [
                    'category_id',
                    'amount',
                    'expense_date',
                ],
            ]);
    }

    // Menguji pagination dan filter pendapatan
    public function test_income_pagination_and_filtering(): void
    {
        Sanctum::actingAs(User::factory()->create());

        foreach (['2026-12-28', '2026-12-29'] as $date) {
            $this->postJson('/api/v1/incomes', [
                'platform' => 'gojek',
                'order_amount' => '150000.00',
                'income_date' => $date,
            ])->assertCreated();
        }

        $this->getJson('/api/v1/incomes?per_page=1&platform=gojek')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.income_date', '2026-12-29');

        $this->getJson('/api/v1/incomes?start_date=2026-12-29&end_date=2026-12-29')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/v1/incomes?per_page=101')
            ->assertUnprocessable();

        $this->getJson('/api/v1/incomes?start_date=2026-12-29&end_date=2026-12-28')
            ->assertUnprocessable();
    }

    // Menguji filter kategori pengeluaran
    public function test_expense_filtering(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->seed(ExpenseCategorySeeder::class);

        $fuel = ExpenseCategory::where('slug', 'fuel')->firstOrFail();
        $food = ExpenseCategory::where('slug', 'food')->firstOrFail();

        foreach ([$fuel, $food] as $category) {
            $this->postJson('/api/v1/expenses', [
                'category_id' => $category->id,
                'amount' => '10000.00',
                'expense_date' => '2026-12-29',
            ])->assertCreated();
        }

        $this->getJson('/api/v1/expenses?category_id='.$fuel->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.category.slug', 'fuel');
    }

    // Memastikan data tidak dapat diakses pengguna lain
    public function test_transaction_ownership_is_enforced(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        Sanctum::actingAs($owner);

        $incomePayload = [
            'platform' => 'gojek',
            'order_amount' => '10000.00',
            'income_date' => '2026-12-29',
        ];

        $incomeId = $this->postJson('/api/v1/incomes', $incomePayload)
            ->assertCreated()
            ->json('data.id');

        $this->seed(ExpenseCategorySeeder::class);

        $expensePayload = [
            'category_id' => ExpenseCategory::firstOrFail()->id,
            'amount' => '1000.00',
            'expense_date' => '2026-12-29',
        ];

        $expenseId = $this->postJson('/api/v1/expenses', $expensePayload)
            ->assertCreated()
            ->json('data.id');

        Sanctum::actingAs($other);

        $this->getJson('/api/v1/incomes')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/v1/expenses')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson("/api/v1/incomes/{$incomeId}")->assertNotFound();
        $this->putJson("/api/v1/incomes/{$incomeId}", $incomePayload)->assertNotFound();
        $this->deleteJson("/api/v1/incomes/{$incomeId}")->assertNotFound();

        $this->getJson("/api/v1/expenses/{$expenseId}")->assertNotFound();
        $this->putJson("/api/v1/expenses/{$expenseId}", $expensePayload)->assertNotFound();
        $this->deleteJson("/api/v1/expenses/{$expenseId}")->assertNotFound();

        $this->postJson('/api/v1/incomes', array_merge($incomePayload, [
            'user_id' => $owner->id,
        ]))->assertUnprocessable();

        $this->assertDatabaseHas('incomes', ['id' => $incomeId]);
        $this->assertDatabaseHas('expenses', ['id' => $expenseId]);
    }

    // Memastikan autentikasi diwajibkan
    public function test_transactions_require_authentication(): void
    {
        $this->getJson('/api/v1/incomes')->assertUnauthorized();
        $this->getJson('/api/v1/expenses')->assertUnauthorized();
        $this->getJson('/api/v1/expense-categories')->assertUnauthorized();
        $this->postJson('/api/v1/incomes')->assertUnauthorized();
        $this->postJson('/api/v1/expenses')->assertUnauthorized();
    }

    // Memastikan perhitungan uang tetap presisi
    public function test_money_calculation_is_exact(): void
    {
        $this->assertSame('0.30', Money::add('0.10', '0.20'));

        $this->assertSame(
            '19999999999999.98',
            Money::add('9999999999999.99', '9999999999999.99')
        );
    }
}

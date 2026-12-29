<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\User;
use App\Services\ServiceSchedule;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardReportApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Menggunakan database SQLite sementara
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

    // Membuat pengguna pengujian
    private function authenticate(): User
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        return $user;
    }

    // Menyiapkan transaksi milik pengguna
    private function transactions(User $user): void
    {
        $user->incomes()->create([
            'platform' => 'gojek',
            'order_amount' => '150000.00',
            'tip_amount' => '15000.00',
            'income_date' => '2026-12-29',
        ]);

        $category = ExpenseCategory::factory()->create();

        $user->expenses()->create([
            'category_id' => $category->id,
            'amount' => '35000.00',
            'expense_date' => '2026-12-29',
        ]);
    }

    // Menguji ringkasan dashboard
    public function test_dashboard_summary(): void
    {
        $user = $this->authenticate();

        $this->transactions($user);

        $this->getJson(
            '/api/v1/dashboard?start_date=2026-12-29&end_date=2026-12-29'
        )
            ->assertOk()
            ->assertJsonPath('data.total_order_income', '150000.00')
            ->assertJsonPath('data.total_tip', '15000.00')
            ->assertJsonPath('data.total_income', '165000.00')
            ->assertJsonPath('data.total_expense', '35000.00')
            ->assertJsonPath('data.net_income', '130000.00')
            ->assertJsonCount(7, 'data.weekly_series')
            ->assertJsonPath('data.weekly_series.6.date', '2026-12-29')
            ->assertJsonCount(2, 'data.recent_transactions')
            ->assertJsonPath('data.next_service', null);
    }

    // Menguji laporan harian
    public function test_daily_report(): void
    {
        $user = $this->authenticate();

        $this->transactions($user);

        $this->getJson('/api/v1/reports?period=daily&date=2026-12-29')
            ->assertOk()
            ->assertJsonPath('data.period', 'daily')
            ->assertJsonPath('data.net_income', '130000.00')
            ->assertJsonCount(1, 'data.series');
    }

    // Menguji periode mingguan
    public function test_weekly_report(): void
    {
        $user = $this->authenticate();

        $this->transactions($user);

        $this->getJson('/api/v1/reports?period=weekly&date=2026-12-29')
            ->assertOk()
            ->assertJsonPath('data.start_date', '2026-12-28')
            ->assertJsonPath('data.end_date', '2027-01-03')
            ->assertJsonPath('data.net_income', '130000.00')
            ->assertJsonCount(7, 'data.series');
    }

    // Menguji periode bulanan
    public function test_monthly_report(): void
    {
        $user = $this->authenticate();

        $this->transactions($user);

        $this->getJson('/api/v1/reports?period=monthly&date=2026-12-29')
            ->assertOk()
            ->assertJsonPath('data.start_date', '2026-12-01')
            ->assertJsonPath('data.end_date', '2026-12-31')
            ->assertJsonPath('data.net_income', '130000.00')
            ->assertJsonCount(31, 'data.series');
    }

    // Menguji laporan custom dan hari tanpa transaksi
    public function test_custom_report(): void
    {
        $user = $this->authenticate();

        $this->transactions($user);

        $this->getJson(
            '/api/v1/reports?period=custom&start_date=2026-12-28&end_date=2026-12-30'
        )
            ->assertOk()
            ->assertJsonCount(3, 'data.series')
            ->assertJsonPath('data.series.0.total_income', '0.00')
            ->assertJsonPath('data.series.1.total_income', '165000.00')
            ->assertJsonPath('data.series.2.net_income', '0.00');
    }

    // Memastikan laporan hanya berisi transaksi pemilik
    public function test_financial_data_is_isolated(): void
    {
        $owner = $this->authenticate();

        $this->transactions($owner);

        $this->authenticate();

        $this->getJson('/api/v1/reports?period=daily&date=2026-12-29')
            ->assertOk()
            ->assertJsonPath('data.total_income', '0.00')
            ->assertJsonPath('data.total_expense', '0.00')
            ->assertJsonPath('data.net_income', '0.00');

        $this->getJson(
            '/api/v1/dashboard?start_date=2026-12-29&end_date=2026-12-29'
        )
            ->assertOk()
            ->assertJsonCount(0, 'data.recent_transactions');
    }

    // Menguji validasi filter dan autentikasi
    public function test_invalid_filters_and_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')
            ->assertUnauthorized();

        $this->getJson('/api/v1/reports?period=daily')
            ->assertUnauthorized();

        $this->authenticate();

        $this->getJson('/api/v1/reports?period=invalid')
            ->assertUnprocessable();

        $this->getJson('/api/v1/reports?period=custom')
            ->assertUnprocessable();

        $this->getJson('/api/v1/dashboard?start_date=2026-12-29')
            ->assertUnprocessable();

        $this->getJson(
            '/api/v1/reports?period=custom&start_date=2025-01-01&end_date=2026-12-31'
        )->assertUnprocessable();
    }

    // Menguji kondisi tanpa pendapatan dan saldo negatif
    public function test_empty_report_and_negative_net_income(): void
    {
        $user = $this->authenticate();

        $this->getJson('/api/v1/reports?period=daily')
            ->assertOk()
            ->assertJsonPath(
                'data.start_date',
                ServiceSchedule::today()->toDateString()
            )
            ->assertJsonPath('data.net_income', '0.00');

        $category = ExpenseCategory::factory()->create();

        $user->expenses()->create([
            'category_id' => $category->id,
            'amount' => '50000.00',
            'expense_date' => '2026-12-29',
        ]);

        $this->getJson('/api/v1/reports?period=daily&date=2026-12-29')
            ->assertOk()
            ->assertJsonPath('data.net_income', '-50000.00');
    }

    // Menguji jadwal servis terdekat pada dashboard
    public function test_dashboard_returns_next_service(): void
    {
        $user = $this->authenticate();

        $vehicle = $user->vehicles()->create([
            'brand' => 'Honda',
            'model' => 'Beat',
            'plate_number' => 'D 1234 AB',
        ]);

        $date = ServiceSchedule::today()->subMonthsNoOverflow(2)
            ->toDateString();

        $response = $this->postJson('/api/v1/service-reminders', [
            'vehicle_id' => $vehicle->id,
            'service_type' => 'Ganti oli',
            'last_service_date' => $date,
            'interval_months' => 1,
        ])->assertCreated();

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.next_service.id', $response->json('data.id'))
            ->assertJsonPath('data.next_service.status', 'overdue');
    }
}

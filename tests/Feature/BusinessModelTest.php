<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\NotificationSetting;
use App\Models\ServiceRecord;
use App\Models\ServiceReminder;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\ExpenseCategorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BusinessModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mengisolasi pengujian pada SQLite in-memory
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);

        DB::purge('sqlite');

        $connection = DB::connection('sqlite');

        $this->assertSame(':memory:', $connection->getDatabaseName());
        $this->assertSame(
            '',
            $connection->selectOne('PRAGMA database_list')->file
        );

        $this->artisan('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ])->assertExitCode(0);
    }

    public function test_business_model_relationships(): void
    {
        // Membuat data yang saling berelasi
        $user = User::factory()->create();

        $category = ExpenseCategory::factory()->create();

        $income = Income::factory()
            ->for($user)
            ->create();

        $expense = Expense::factory()
            ->for($user)
            ->for($category, 'category')
            ->create();

        $vehicle = Vehicle::factory()
            ->for($user)
            ->create();

        $reminder = ServiceReminder::factory()
            ->for($vehicle)
            ->create();

        $record = ServiceRecord::factory()
            ->for($reminder, 'serviceReminder')
            ->create();

        $setting = NotificationSetting::factory()
            ->for($user)
            ->create();

        // Memeriksa empat relasi pengguna
        $this->assertTrue($user->incomes->contains($income));
        $this->assertTrue($user->expenses->contains($expense));
        $this->assertTrue($user->vehicles->contains($vehicle));
        $this->assertTrue($user->notificationSetting->is($setting));

        // Memeriksa sepuluh relasi lainnya
        $this->assertTrue($income->user->is($user));
        $this->assertTrue($expense->user->is($user));
        $this->assertTrue($expense->category->is($category));
        $this->assertTrue($category->expenses->contains($expense));
        $this->assertTrue($vehicle->user->is($user));
        $this->assertTrue($vehicle->serviceReminders->contains($reminder));
        $this->assertTrue($reminder->vehicle->is($vehicle));
        $this->assertTrue($reminder->serviceRecords->contains($record));
        $this->assertTrue($record->serviceReminder->is($reminder));
        $this->assertTrue($setting->user->is($user));
    }

    public function test_casting_defaults_and_mass_assignment(): void
    {
        // Memeriksa casting nominal dan tanggal
        $income = Income::factory()->create([
            'order_amount' => '150000.00',
            'tip_amount' => '15000.00',
            'income_date' => '2026-12-28',
        ]);

        $this->assertSame('150000.00', $income->order_amount);
        $this->assertSame('15000.00', $income->tip_amount);
        $this->assertSame(
            '2026-12-28',
            $income->income_date->toDateString()
        );

        $this->assertSame('0.00', (new Income)->tip_amount);

        $setting = new NotificationSetting;

        $this->assertTrue($setting->service_reminder_enabled);
        $this->assertSame(7, $setting->remind_before_days);

        // Memeriksa perlindungan mass assignment
        $this->assertFalse($income->isFillable('user_id'));
        $this->assertFalse((new Expense)->isFillable('user_id'));
        $this->assertFalse((new Vehicle)->isFillable('user_id'));
        $this->assertFalse((new ServiceReminder)->isFillable('vehicle_id'));
        $this->assertFalse((new ServiceRecord)->isFillable('service_reminder_id'));
        $this->assertFalse($setting->isFillable('user_id'));
        $this->assertFalse((new ServiceReminder)->isFillable('next_service_date'));
    }

    public function test_expense_category_seeder_is_idempotent(): void
    {
        // Menjalankan seeder dua kali
        $this->seed(ExpenseCategorySeeder::class);
        $this->seed(ExpenseCategorySeeder::class);

        $this->assertDatabaseCount('expense_categories', 6);

        $this->assertDatabaseHas('expense_categories', [
            'name' => 'Bensin',
            'slug' => 'fuel',
        ]);

        $this->assertDatabaseHas('expense_categories', [
            'name' => 'Lainnya',
            'slug' => 'other',
        ]);
    }

    public function test_user_with_income_cannot_be_deleted(): void
    {
        // Memeriksa foreign key RESTRICT
        $user = User::factory()->create();

        Income::factory()
            ->for($user)
            ->create();

        $this->expectException(QueryException::class);

        $user->delete();
    }

    public function test_notification_setting_is_unique_per_user(): void
    {
        // Mencegah pengaturan notifikasi ganda
        $user = User::factory()->create();

        NotificationSetting::factory()
            ->for($user)
            ->create();

        $this->expectException(QueryException::class);

        NotificationSetting::factory()
            ->for($user)
            ->create();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ServiceSchedule;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VehicleServiceApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mengisolasi database testing dari MySQL lokal
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.foreign_key_constraints' => true,
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);

        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection('sqlite')->getDatabaseName());
        $this->assertSame('', DB::connection('sqlite')->selectOne('PRAGMA database_list')->file);

        $this->artisan('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ])->assertExitCode(0);
    }

    private function authenticate(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function vehiclePayload(string $plate = 'D 1234 AB'): array
    {
        return [
            'brand' => 'Honda',
            'model' => 'Beat',
            'plate_number' => $plate,
            'production_year' => 2023,
        ];
    }

    private function createVehicle(string $plate = 'D 1234 AB'): int
    {
        return $this->postJson('/api/v1/vehicles', $this->vehiclePayload($plate))
            ->assertCreated()->json('data.id');
    }

    private function reminderPayload(int $vehicle, ?string $date = null, int $months = 1): array
    {
        return [
            'vehicle_id' => $vehicle,
            'service_type' => 'Ganti oli',
            'last_service_date' => $date ?? ServiceSchedule::today()->subMonthsNoOverflow(2)->toDateString(),
            'interval_months' => $months,
            'notes' => 'Servis rutin',
        ];
    }

    private function createReminder(int $vehicle, ?string $date = null): int
    {
        return $this->postJson('/api/v1/service-reminders', $this->reminderPayload($vehicle, $date))
            ->assertCreated()->json('data.id');
    }

    // Menguji CRUD kendaraan dan nomor polisi unik per pengguna
    public function test_vehicle_crud_and_plate_uniqueness(): void
    {
        $this->authenticate();
        $id = $this->createVehicle('d 1234 ab');
        $this->getJson("/api/v1/vehicles/{$id}")
            ->assertOk()->assertJsonPath('data.plate_number', 'D 1234 AB');

        $this->postJson('/api/v1/vehicles', $this->vehiclePayload())->assertUnprocessable();
        $this->putJson("/api/v1/vehicles/{$id}", $this->vehiclePayload())
            ->assertOk();

        $this->getJson('/api/v1/vehicles?per_page=1')
            ->assertOk()->assertJsonPath('meta.total', 1);

        $this->deleteJson("/api/v1/vehicles/{$id}")->assertOk()->assertJsonPath('data', null);
        $this->getJson("/api/v1/vehicles/{$id}")->assertNotFound();
    }

    // Memastikan nomor polisi boleh sama pada akun berbeda
    public function test_vehicle_plate_is_scoped_to_owner(): void
    {
        $this->authenticate();
        $this->createVehicle();
        $this->authenticate();
        $this->createVehicle();

        $this->getJson('/api/v1/vehicles')->assertOk()->assertJsonPath('meta.total', 1);
    }

    // Menguji validasi kendaraan
    public function test_vehicle_validation(): void
    {
        $this->authenticate();

        $this->postJson('/api/v1/vehicles', [
            'brand' => '',
            'production_year' => 1800,
        ])->assertUnprocessable();
        $this->getJson('/api/v1/vehicles?per_page=101')->assertUnprocessable();
    }

    // Menguji CRUD pengingat dan penambahan bulan tanpa overflow
    public function test_reminder_crud_and_month_end(): void
    {
        $this->authenticate();
        $vehicle = $this->createVehicle();
        $payload = $this->reminderPayload($vehicle, '2024-01-31');

        $response = $this->postJson('/api/v1/service-reminders', $payload)
            ->assertCreated()->assertJsonPath('data.next_service_date', '2024-02-29');
        $id = $response->json('data.id');

        $this->getJson("/api/v1/service-reminders/{$id}/history")
            ->assertOk()->assertJsonPath('meta.total', 0);

        $payload['interval_months'] = 2;
        $this->putJson("/api/v1/service-reminders/{$id}", $payload)
            ->assertOk()->assertJsonPath('data.next_service_date', '2024-03-31');

        $this->getJson("/api/v1/service-reminders/{$id}")->assertOk();
        $this->deleteJson("/api/v1/vehicles/{$vehicle}")->assertUnprocessable();
        $this->deleteJson("/api/v1/service-reminders/{$id}")->assertOk();
        $this->deleteJson("/api/v1/vehicles/{$vehicle}")->assertOk();
    }

    // Menguji validasi interval dan tanggal
    public function test_reminder_validation(): void
    {
        $this->authenticate();
        $vehicle = $this->createVehicle();

        $this->postJson('/api/v1/service-reminders', $this->reminderPayload($vehicle, '2024-01-31', 61))
            ->assertUnprocessable();

        $this->postJson('/api/v1/service-reminders', $this->reminderPayload(
            $vehicle, ServiceSchedule::today()->addDay()->toDateString()
        ))->assertUnprocessable();

        $this->postJson('/api/v1/service-reminders', $this->reminderPayload(999999))
            ->assertUnprocessable();
    }

    // Menguji pencatatan servis dan perlindungan riwayat
    public function test_complete_service_updates_schedule_and_history(): void
    {
        $this->authenticate();
        $vehicle = $this->createVehicle();
        $id = $this->createReminder($vehicle);
        $date = ServiceSchedule::today()->toDateString();

        $payload = ['service_date' => $date, 'notes' => 'Oli baru'];
        $this->postJson("/api/v1/service-reminders/{$id}/complete", $payload)
            ->assertOk()
            ->assertJsonPath('data.last_service_date', $date)
            ->assertJsonPath('data.next_service_date', ServiceSchedule::nextDate($date, 1));

        $this->getJson("/api/v1/service-reminders/{$id}/history")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.vehicle_id', $vehicle)
            ->assertJsonPath('data.0.notes', 'Oli baru');

        $this->postJson("/api/v1/service-reminders/{$id}/complete", $payload)
            ->assertUnprocessable();

        $this->getJson("/api/v1/service-reminders/{$id}/history")
            ->assertOk()->assertJsonPath('meta.total', 1);

        $otherVehicle = $this->createVehicle('D 5678 CD');
        $move = $this->reminderPayload($otherVehicle, $date);
        $this->putJson("/api/v1/service-reminders/{$id}", $move)->assertUnprocessable();

        $this->deleteJson("/api/v1/service-reminders/{$id}")->assertUnprocessable();
        $this->deleteJson("/api/v1/vehicles/{$vehicle}")->assertUnprocessable();
    }

    // Menolak pencatatan servis di masa depan atau sebelum servis terakhir
    public function test_complete_service_rejects_invalid_dates(): void
    {
        $this->authenticate();
        $vehicle = $this->createVehicle();
        $id = $this->createReminder($vehicle, ServiceSchedule::today()->toDateString());

        foreach ([-1, 1] as $offset) {
            $this->postJson("/api/v1/service-reminders/{$id}/complete", [
                'service_date' => ServiceSchedule::today()->addDays($offset)->toDateString(),
            ])->assertUnprocessable();
        }

        $this->getJson("/api/v1/service-reminders/{$id}/history")
            ->assertOk()->assertJsonPath('meta.total', 0);
    }

    // Menguji seluruh status dan filter pengingat menggunakan jadwal fixture
    public function test_reminder_status_and_filtering(): void
    {
        $user = $this->authenticate();
        $vehicle = $user->vehicles()->findOrFail($this->createVehicle());

        foreach ([-1, 0, 3, 8] as $days) {
            $nextDate = ServiceSchedule::today()->addDays($days);
            $reminder = $vehicle->serviceReminders()->make([
                'service_type' => 'Servis',
                'last_service_date' => $nextDate->subMonthsNoOverflow(1)->toDateString(),
                'interval_months' => 1,
            ]);
            $reminder->next_service_date = $nextDate->toDateString();
            $reminder->save();
        }

        foreach (['overdue' => -1, 'due_today' => 0, 'due_soon' => 3, 'upcoming' => 8] as $status => $days) {
            $this->getJson('/api/v1/service-reminders?status='.$status.'&vehicle_id='.$vehicle->id)
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.status', $status)
                ->assertJsonPath('data.0.days_remaining', $days);
        }

        $this->putJson('/api/v1/settings/notifications', [
            'service_reminder_enabled' => true,
            'remind_before_days' => 0,
        ])->assertOk();

        $this->getJson('/api/v1/service-reminders?status=due_soon')
            ->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/service-reminders?status=upcoming')
            ->assertOk()->assertJsonPath('meta.total', 2);
    }

    // Menguji default, perubahan, dan isolasi pengaturan notifikasi
    public function test_notification_settings_are_per_user(): void
    {
        $this->authenticate();

        $this->getJson('/api/v1/settings/notifications')
            ->assertOk()->assertJsonPath('data.service_reminder_enabled', true)
            ->assertJsonPath('data.remind_before_days', 7);

        $this->putJson('/api/v1/settings/notifications', [
            'service_reminder_enabled' => false,
            'remind_before_days' => 14,
        ])->assertOk()->assertJsonPath('data.service_reminder_enabled', false);

        $this->getJson('/api/v1/settings/notifications')
            ->assertOk()->assertJsonPath('data.remind_before_days', 14);

        $this->putJson('/api/v1/settings/notifications', [
            'service_reminder_enabled' => true,
            'remind_before_days' => 31,
        ])->assertUnprocessable();

        $this->authenticate();
        $this->getJson('/api/v1/settings/notifications')
            ->assertOk()->assertJsonPath('data.remind_before_days', 7);
    }

    // Memastikan kendaraan, pengingat dan riwayat tidak bocor antar pengguna
    public function test_vehicle_and_reminder_ownership_is_enforced(): void
    {
        $this->authenticate();
        $vehicle = $this->createVehicle();
        $id = $this->createReminder($vehicle);

        $this->authenticate();
        $this->getJson('/api/v1/vehicles')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/service-reminders')->assertOk()->assertJsonPath('meta.total', 0);

        $this->getJson("/api/v1/vehicles/{$vehicle}")->assertNotFound();
        $this->putJson("/api/v1/vehicles/{$vehicle}", $this->vehiclePayload())->assertNotFound();
        $this->deleteJson("/api/v1/vehicles/{$vehicle}")->assertNotFound();
        $this->getJson("/api/v1/service-reminders/{$id}")->assertNotFound();
        $this->putJson("/api/v1/service-reminders/{$id}", $this->reminderPayload($vehicle))->assertNotFound();
        $this->deleteJson("/api/v1/service-reminders/{$id}")->assertNotFound();
        $this->postJson("/api/v1/service-reminders/{$id}/complete", [
            'service_date' => ServiceSchedule::today()->toDateString(),
        ])->assertNotFound();
        $this->getJson("/api/v1/service-reminders/{$id}/history")->assertNotFound();
        $this->postJson('/api/v1/service-reminders', $this->reminderPayload($vehicle))->assertUnprocessable();

        $this->assertDatabaseHas('vehicles', ['id' => $vehicle]);
        $this->assertDatabaseHas('service_reminders', ['id' => $id]);
    }

    // Memastikan seluruh modul membutuhkan autentikasi
    public function test_vehicle_service_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/vehicles')->assertUnauthorized();
        $this->postJson('/api/v1/vehicles')->assertUnauthorized();
        $this->getJson('/api/v1/service-reminders')->assertUnauthorized();
        $this->postJson('/api/v1/service-reminders')->assertUnauthorized();
        $this->getJson('/api/v1/service-reminders/1/history')->assertUnauthorized();
        $this->postJson('/api/v1/service-reminders/1/complete')->assertUnauthorized();
        $this->getJson('/api/v1/settings/notifications')->assertUnauthorized();
        $this->putJson('/api/v1/settings/notifications')->assertUnauthorized();
    }
}

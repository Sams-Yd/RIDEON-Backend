<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mengisolasi pengujian pada database sementara
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.foreign_key_constraints' => true,
            'cache.default' => 'array',
            'session.driver' => 'array',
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

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Example Driver',
            'email' => 'driver@example.com',
            'password' => 'ExamplePassword123',
            'password_confirmation' => 'ExamplePassword123',
            'device_name' => 'Test Device',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'driver@example.com')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                    'token_type',
                    'expires_at',
                ],
            ]);

        $user = User::query()
            ->where('email', 'driver@example.com')
            ->firstOrFail();

        $this->assertTrue(Hash::check(
            'ExamplePassword123',
            $user->password
        ));

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_register_rejects_invalid_input(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'email' => 'invalid-email',
            'password' => '123',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors']);
    }

    public function test_login_accepts_valid_credentials_and_rejects_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => 'ExamplePassword123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'WrongPassword',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'ExamplePassword123',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');
    }

    public function test_profile_update_and_logout(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('Test Device')->plainTextToken;

        $user->createToken('Second Device');

        $this->withToken($token)
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->withToken($token)
            ->patchJson('/api/v1/profile', [
                'name' => 'Updated Driver',
            ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Driver');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertSame(1, $user->tokens()->count());

        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/profile')
            ->assertUnauthorized();
    }

    public function test_invalid_and_expired_tokens_are_rejected(): void
    {
        $this->getJson('/api/v1/profile')
            ->assertUnauthorized();

        $user = User::factory()->create();

        $token = $user->createToken(
            'Expired Device',
            ['*'],
            now()->subDay()
        )->plainTextToken;

        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/profile')
            ->assertUnauthorized();
    }

    public function test_password_change_revokes_all_tokens(): void
    {
        $user = User::factory()->create([
            'password' => 'ExamplePassword123',
        ]);

        $token = $user->createToken('Device One')->plainTextToken;

        $user->createToken('Device Two');

        $this->withToken($token)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'ExamplePassword123',
                'password' => 'NewExamplePassword123',
                'password_confirmation' => 'NewExamplePassword123',
            ])->assertOk();

        $this->assertTrue(
            Hash::check('NewExamplePassword123', $user->fresh()->password)
        );

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'driver@example.com',
                'password' => 'ExamplePassword123',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'driver@example.com',
            'password' => 'ExamplePassword123',
        ])->assertStatus(429);
    }
}

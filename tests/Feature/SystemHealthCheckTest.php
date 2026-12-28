<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SystemHealthCheckTest extends TestCase
{
    // Menguji health check ketika database tersedia
    public function test_health_check_returns_success_when_database_is_available(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andReturn([(object) ['1' => 1]]);

        $response = $this->getJson('/api/v1/health');

        $response
            ->assertStatus(Response::HTTP_OK)
            ->assertExactJson([
                'success' => true,
                'message' => 'RIDEON API berjalan dengan baik',
                'data' => [
                    'status' => 'ok',
                    'version' => 'v1',
                ],
            ]);
    }

    // Menguji respons ketika koneksi database gagal
    public function test_health_check_returns_service_unavailable_when_database_fails(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new RuntimeException(
                'Simulated database connection failure'
            ));

        $response = $this->getJson('/api/v1/health');

        $response
            ->assertStatus(Response::HTTP_SERVICE_UNAVAILABLE)
            ->assertExactJson([
                'success' => false,
                'message' => 'Layanan sementara tidak tersedia',
                'data' => null,
            ]);
    }

    // Memastikan detail exception tidak ditampilkan kepada client
    public function test_health_check_does_not_expose_internal_error_details(): void
    {
        config(['app.debug' => true]);

        $internalMessage = 'RIDEON_TEST_INTERNAL_FAILURE';

        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new RuntimeException($internalMessage));

        $response = $this->getJson('/api/v1/health');

        $response
            ->assertStatus(Response::HTTP_SERVICE_UNAVAILABLE)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Layanan sementara tidak tersedia')
            ->assertDontSee($internalMessage, false)
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace');
    }

    // Memastikan endpoint menolak HTTP method yang tidak didukung
    public function test_health_check_rejects_unsupported_http_method(): void
    {
        $response = $this->postJson('/api/v1/health');

        $response
            ->assertStatus(Response::HTTP_METHOD_NOT_ALLOWED)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'HTTP method tidak diizinkan')
            ->assertJsonPath('data', null);
    }

    // Memastikan nama route health check sesuai standar
    public function test_health_check_has_correct_route_name(): void
    {
        $this->assertSame(
            '/api/v1/health',
            route('api.v1.health', [], false)
        );
    }

    // Memastikan endpoint pengujian API sebelumnya tetap berjalan
    public function test_existing_api_routing_endpoint_remains_available(): void
    {
        $response = $this->getJson('/api/v1/test');

        $response
            ->assertStatus(Response::HTTP_OK)
            ->assertExactJson([
                'message' => 'RIDEON API v1 is running',
                'version' => 'v1',
            ]);
    }
}

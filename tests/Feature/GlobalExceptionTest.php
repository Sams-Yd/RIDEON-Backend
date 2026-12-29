<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GlobalExceptionTest extends TestCase
{
    // Menguji endpoint yang tidak ditemukan
    public function test_not_found_exception(): void
    {
        $response = $this->get('/api/v1/not-found');

        $response->assertStatus(404)
            ->assertExactJson([
                'success' => false,
                'message' => 'Data tidak ditemukan',
                'data' => null,
            ]);
    }

    // Menguji request tanpa autentikasi
    public function test_unauthenticated_exception(): void
    {
        Route::get('/api/testing/protected', function () {
            return response()->json(['success' => true]);
        })->middleware('auth:sanctum');

        $this->get('/api/testing/protected')
            ->assertStatus(401)
            ->assertExactJson([
                'success' => false,
                'message' => 'Pengguna belum terautentikasi',
                'data' => null,
            ]);
    }

    // Menguji akses yang tidak diizinkan
    public function test_forbidden_exception(): void
    {
        Route::get('/api/testing/forbidden', function () {
            abort(403);
        });

        $this->getJson('/api/testing/forbidden')
            ->assertStatus(403)
            ->assertExactJson([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses',
                'data' => null,
            ]);
    }

    // Menguji HTTP method yang tidak sesuai
    public function test_method_not_allowed_exception(): void
    {
        $this->postJson('/api/v1/test')
            ->assertStatus(405)
            ->assertHeader('Allow')
            ->assertExactJson([
                'success' => false,
                'message' => 'HTTP method tidak diizinkan',
                'data' => null,
            ]);
    }

    // Menguji exception validasi input
    public function test_validation_exception(): void
    {
        Route::post('/api/testing/validation', function (Request $request) {
            $request->validate([
                'email' => ['required', 'email'],
            ]);

            return response()->json(['success' => true]);
        });

        $this->postJson('/api/testing/validation', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validasi gagal')
            ->assertJsonPath('data', null)
            ->assertJsonValidationErrors(['email']);
    }

    // Menguji response ketika batas request terlampaui
    public function test_too_many_requests_exception(): void
    {
        Route::get('/api/testing/throttle', function () {
            abort(429, 'Too Many Requests', [
                'Retry-After' => '60',
            ]);
        });

        $this->getJson('/api/testing/throttle')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '60')
            ->assertExactJson([
                'success' => false,
                'message' => 'Terlalu banyak request',
                'data' => null,
            ]);
    }

    // Memastikan informasi internal tidak dikirim ke frontend
    public function test_internal_server_exception(): void
    {
        config(['app.debug' => true]);

        Route::get('/api/testing/server-error', function () {
            throw new \RuntimeException('INTERNAL_TEST_ERROR');
        });

        $this->getJson('/api/testing/server-error')
            ->assertStatus(500)
            ->assertExactJson([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server',
                'data' => null,
            ]);
    }
}

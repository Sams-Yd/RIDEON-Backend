<?php

namespace Tests\Feature;

use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class CorsTest extends TestCase
{
    // Menyiapkan origin khusus pengujian
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cors.allowed_origins' => [
                'http://localhost:3000',
                'http://127.0.0.1:3000',
            ],
        ]);
    }

    // Menguji origin yang diizinkan
    public function test_allowed_origin(): void
    {
        $this->getJson('/api/v1/test', [
            'Origin' => 'http://localhost:3000',
        ])
            ->assertStatus(Response::HTTP_OK)
            ->assertHeader(
                'Access-Control-Allow-Origin',
                'http://localhost:3000'
            )
            ->assertJsonPath('version', 'v1');
    }

    // Menguji origin yang tidak diizinkan
    public function test_restricted_origin(): void
    {
        $this->getJson('/api/v1/test', [
            'Origin' => 'https://example.org',
        ])
            ->assertStatus(Response::HTTP_OK)
            ->assertHeaderMissing(
                'Access-Control-Allow-Origin'
            );
    }

    // Menguji preflight dari origin yang diizinkan
    public function test_allowed_preflight_request(): void
    {
        $response = $this->call(
            'OPTIONS',
            '/api/v1/test',
            [],
            [],
            [],
            [
                'HTTP_ORIGIN' => 'http://localhost:3000',
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
                'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
            ]
        );

        $response
            ->assertStatus(Response::HTTP_NO_CONTENT)
            ->assertHeader(
                'Access-Control-Allow-Origin',
                'http://localhost:3000'
            )
            ->assertHeader(
                'Access-Control-Max-Age',
                '600'
            );

        // Memeriksa HTTP method yang diizinkan
        $methods = $response->headers->get(
            'Access-Control-Allow-Methods'
        );

        $allowedMethods = array_map(
            'trim',
            explode(',', (string) $methods)
        );

        $this->assertContains('GET', $allowedMethods);

        // Memeriksa header request yang diizinkan
        $headers = $response->headers->get(
            'Access-Control-Allow-Headers'
        );

        $allowedHeaders = array_map(
            'trim',
            explode(',', strtolower((string) $headers))
        );

        $this->assertContains(
            'authorization',
            $allowedHeaders
        );

        $this->assertContains(
            'content-type',
            $allowedHeaders
        );

        // Memastikan response preflight tidak memiliki body
        $this->assertSame('', $response->getContent());
    }

    // Menguji preflight dari origin yang tidak diizinkan
    public function test_restricted_preflight_request(): void
    {
        $this->call(
            'OPTIONS',
            '/api/v1/test',
            [],
            [],
            [],
            [
                'HTTP_ORIGIN' => 'https://example.org',
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
                'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
            ]
        )
            ->assertStatus(Response::HTTP_NO_CONTENT)
            ->assertHeaderMissing(
                'Access-Control-Allow-Origin'
            );
    }

    // Memastikan request tanpa origin tetap berjalan
    public function test_request_without_origin(): void
    {
        $this->getJson('/api/v1/test')
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('version', 'v1');
    }

    // Memastikan credential lintas origin tidak diaktifkan
    public function test_credentials_are_not_supported(): void
    {
        $this->assertFalse(
            config('cors.supports_credentials')
        );

        $this->getJson('/api/v1/test', [
            'Origin' => 'http://localhost:3000',
        ])
            ->assertStatus(Response::HTTP_OK)
            ->assertHeaderMissing(
                'Access-Control-Allow-Credentials'
            );
    }
}

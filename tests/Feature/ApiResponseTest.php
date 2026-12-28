<?php

namespace Tests\Feature;

use App\Helpers\ApiResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    // Menguji response berhasil
    public function test_success_response(): void
    {
        $response = ApiResponse::success(
            ['id' => 1],
            'Data berhasil diambil'
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertSame([
            'success' => true,
            'message' => 'Data berhasil diambil',
            'data' => ['id' => 1],
        ], $response->getData(true));
    }

    // Menguji response penambahan data
    public function test_created_response(): void
    {
        $response = ApiResponse::success(
            ['id' => 1],
            'Data berhasil ditambahkan',
            201
        );

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);
    }

    // Menguji response ketika data tidak ditemukan
    public function test_error_response(): void
    {
        $response = ApiResponse::error(
            'Data tidak ditemukan',
            404
        );

        $this->assertSame(404, $response->getStatusCode());

        $this->assertSame([
            'success' => false,
            'message' => 'Data tidak ditemukan',
            'data' => null,
        ], $response->getData(true));
    }

    // Menguji response kesalahan validasi
    public function test_validation_error_response(): void
    {
        $response = ApiResponse::error(
            'Validasi gagal',
            422,
            [
                'email' => ['Email wajib diisi.'],
            ]
        );

        $data = $response->getData(true);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertFalse($data['success']);
        $this->assertNull($data['data']);

        $this->assertSame(
            ['Email wajib diisi.'],
            $data['errors']['email']
        );
    }

    // Menguji response pagination
    public function test_paginated_response(): void
    {
        $paginator = new LengthAwarePaginator(
            [['id' => 1]],
            1,
            20,
            1
        );

        $response = ApiResponse::paginated($paginator);

        $data = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($data['success']);
        $this->assertSame([['id' => 1]], $data['data']);

        $this->assertSame([
            'current_page' => 1,
            'per_page' => 20,
            'total' => 1,
            'last_page' => 1,
            'from' => 1,
            'to' => 1,
        ], $data['meta']);
    }

    // Menguji pagination ketika data kosong
    public function test_empty_paginated_response(): void
    {
        $paginator = new LengthAwarePaginator(
            [],
            0,
            20,
            1
        );

        $response = ApiResponse::paginated($paginator);

        $data = $response->getData(true);

        $this->assertSame([], $data['data']);
        $this->assertSame(0, $data['meta']['total']);
        $this->assertSame(1, $data['meta']['last_page']);
        $this->assertNull($data['meta']['from']);
        $this->assertNull($data['meta']['to']);
    }
}

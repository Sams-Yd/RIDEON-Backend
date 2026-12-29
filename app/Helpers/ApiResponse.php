<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\Response;

class ApiResponse
{
    // Membuat response ketika request berhasil
    public static function success(
        mixed $data = null,
        string $message = 'Request berhasil',
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    // Membuat response ketika request gagal
    public static function error(
        string $message = 'Terjadi kesalahan',
        int $statusCode = Response::HTTP_BAD_REQUEST,
        ?array $errors = null
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
            'data' => null,
        ];

        // Menambahkan detail kesalahan jika tersedia
        if ($errors !== null) {
            $response['errors'] = (object) $errors;
        }

        return response()->json($response, $statusCode);
    }

    // Membuat response daftar data dengan pagination
    public static function paginated(
        LengthAwarePaginator $paginator,
        string $message = 'Data berhasil diambil',
        ?array $data = null
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,

            // Mengambil data yang telah ditransformasi
            'data' => array_values($data ?? $paginator->items()),

            // Informasi pagination untuk frontend
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ], Response::HTTP_OK);
    }
}

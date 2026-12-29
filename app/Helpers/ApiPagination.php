<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class ApiPagination
{
    // Membentuk response pagination sesuai API Contract
    public static function response(
        LengthAwarePaginator $paginator,
        callable $transform
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Data berhasil diambil',
            'data' => $paginator->getCollection()
                ->map($transform)
                ->values()
                ->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }
}

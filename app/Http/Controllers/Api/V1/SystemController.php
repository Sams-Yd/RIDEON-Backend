<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SystemController extends Controller
{
    // Memeriksa kondisi layanan API dan koneksi database
    public function health(): JsonResponse
    {
        try {
            // Menguji koneksi database tanpa mengubah data
            DB::select('SELECT 1');
        } catch (Throwable $exception) {
            // Mencatat exception melalui mekanisme logging Laravel
            report($exception);

            // Mengembalikan respons tanpa detail kesalahan internal
            return ApiResponse::error(
                message: 'Layanan sementara tidak tersedia',
                statusCode: Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        // Mengembalikan status layanan yang berjalan normal
        return ApiResponse::success(
            data: [
                'status' => 'ok',
                'version' => 'v1',
            ],
            message: 'RIDEON API berjalan dengan baik',
            statusCode: Response::HTTP_OK
        );
    }
}

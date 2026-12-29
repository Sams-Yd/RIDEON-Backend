<?php

use App\Helpers\ApiResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Konfigurasi routing aplikasi
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Mencegah redirect ke halaman login pada request API
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api', 'api/*')
                ? null
                : route('login')
        );

    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // Memastikan exception pada endpoint API menggunakan JSON
        $exceptions->shouldRenderJsonWhen(
            function (Request $request, Throwable $exception): bool {
                return $request->is('api', 'api/*')
                    || $request->expectsJson();
            }
        );

        // Menstandarisasi seluruh exception response API
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {

            // Mempertahankan response untuk halaman web
            if (! $request->is('api', 'api/*')) {
                return $response;
            }

            $statusCode = $response->getStatusCode();

            // Hanya menangani response kesalahan
            // Hanya menangani response kesalahan
            if ($statusCode < Response::HTTP_BAD_REQUEST) {
                return $response;
            }

            // Menangani kesalahan validasi input
            if ($exception instanceof ValidationException) {
                $jsonResponse = ApiResponse::error(
                    'Validasi gagal',
                    $statusCode,
                    $exception->errors()
                );
            } else {

                // Menentukan pesan berdasarkan HTTP status code
                $message = match ($statusCode) {
                    Response::HTTP_BAD_REQUEST => 'Request tidak valid',

                    Response::HTTP_UNAUTHORIZED => 'Pengguna belum terautentikasi',

                    Response::HTTP_FORBIDDEN => 'Anda tidak memiliki hak akses',

                    Response::HTTP_NOT_FOUND => 'Data tidak ditemukan',

                    Response::HTTP_METHOD_NOT_ALLOWED => 'HTTP method tidak diizinkan',

                    419 => 'Sesi telah kedaluwarsa',

                    Response::HTTP_UNPROCESSABLE_ENTITY => 'Validasi gagal',

                    Response::HTTP_TOO_MANY_REQUESTS => 'Terlalu banyak request',

                    Response::HTTP_INTERNAL_SERVER_ERROR => 'Terjadi kesalahan pada server',

                    Response::HTTP_SERVICE_UNAVAILABLE => 'Layanan sedang tidak tersedia',

                    default => $statusCode >= Response::HTTP_INTERNAL_SERVER_ERROR
                        ? 'Terjadi kesalahan pada server'
                        : 'Request gagal',
                };

                $jsonResponse = ApiResponse::error(
                    $message,
                    $statusCode
                );
            }

            // Mempertahankan header penting dari response asli
            foreach ([
                'Allow',
                'Retry-After',
                'WWW-Authenticate',
                'X-RateLimit-Limit',
                'X-RateLimit-Remaining',
                'X-RateLimit-Reset',
            ] as $header) {
                if ($response->headers->has($header)) {
                    $jsonResponse->headers->set(
                        $header,
                        $response->headers->all($header)
                    );
                }
            }

            return $jsonResponse;
        });

    })->create();

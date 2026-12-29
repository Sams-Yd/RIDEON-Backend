<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    // Mendaftarkan akun pengguna dan menerbitkan token
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $result = DB::transaction(function () use ($data) {
            try {
                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                throw ValidationException::withMessages([
                    'email' => ['Email sudah digunakan.'],
                ]);
            }

            return $this->issueToken(
                $user,
                $data['device_name'] ?? null
            );
        });

        return ApiResponse::success(
            data: $result,
            message: 'Registrasi berhasil',
            statusCode: 201
        );
    }

    // Memeriksa kredensial dan menerbitkan token baru
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()
            ->where('email', $data['email'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error(
                message: 'Email atau password salah',
                statusCode: 401
            );
        }

        return ApiResponse::success(
            data: $this->issueToken(
                $user,
                $data['device_name'] ?? null
            ),
            message: 'Login berhasil'
        );
    }

    // Mencabut token yang sedang digunakan
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return ApiResponse::error(
                message: 'Token tidak valid',
                statusCode: 401
            );
        }

        $token->delete();

        return ApiResponse::success(
            message: 'Logout berhasil'
        );
    }

    // Membuat token dengan masa berlaku 30 hari
    private function issueToken(User $user, ?string $deviceName): array
    {
        $expiresAt = now()->addDays(30);

        $token = $user->createToken(
            $deviceName ?: 'RIDEON Android',
            ['*'],
            $expiresAt
        );

        return [
            'user' => UserResource::make($user)->resolve(),
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt
                ->copy()
                ->setTimezone('Asia/Jakarta')
                ->toIso8601String(),
        ];
    }
}

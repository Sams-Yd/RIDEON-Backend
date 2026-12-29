<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    // Menampilkan profil pengguna terautentikasi
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            data: UserResource::make($request->user())->resolve(),
            message: 'Profil berhasil diambil'
        );
    }

    // Memperbarui nama pengguna
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->update($request->validated());

        return ApiResponse::success(
            data: UserResource::make($user)->resolve(),
            message: 'Profil berhasil diperbarui'
        );
    }

    // Mengubah password dan mencabut seluruh token
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Password saat ini salah.'],
            ]);
        }

        DB::transaction(function () use ($user, $data) {
            $user->update([
                'password' => $data['password'],
            ]);

            $user->tokens()->delete();
        });

        return ApiResponse::success(
            message: 'Password berhasil diubah. Silakan login kembali.'
        );
    }
}

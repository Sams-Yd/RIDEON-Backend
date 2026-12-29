<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiPagination;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Services\ServiceSchedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VehicleController extends Controller
{
    // Menampilkan kendaraan milik pengguna
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $paginator = $request->user()->vehicles()
            ->orderByDesc('id')
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 20),
                page: (int) ($filters['page'] ?? 1)
            );

        return ApiPagination::response($paginator, fn (Vehicle $vehicle) => $this->transform($vehicle));
    }

    // Menambahkan kendaraan
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateVehicle($request);

        try {
            $vehicle = $request->user()->vehicles()->create($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'plate_number' => ['Nomor polisi sudah terdaftar pada akun ini.'],
            ]);
        }

        return ApiResponse::success(
            data: $this->transform($vehicle),
            message: 'Kendaraan berhasil ditambahkan',
            statusCode: 201
        );
    }

    // Menampilkan detail kendaraan
    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::success(
            data: $this->transform($request->user()->vehicles()->findOrFail($id))
        );
    }

    // Memperbarui kendaraan
    public function update(Request $request, string $id): JsonResponse
    {
        $vehicle = $request->user()->vehicles()->findOrFail($id);

        try {
            $vehicle->update($this->validateVehicle($request, $vehicle));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'plate_number' => ['Nomor polisi sudah terdaftar pada akun ini.'],
            ]);
        }

        return ApiResponse::success(
            data: $this->transform($vehicle->refresh()),
            message: 'Kendaraan berhasil diperbarui'
        );
    }

    // Melindungi pengingat dan riwayat dari penghapusan
    public function destroy(Request $request, string $id): JsonResponse
    {
        DB::transaction(function () use ($request, $id) {
            $vehicle = $request->user()->vehicles()->lockForUpdate()->findOrFail($id);

            if ($vehicle->serviceReminders()->exists()) {
                throw ValidationException::withMessages([
                    'vehicle' => ['Kendaraan masih memiliki pengingat servis.'],
                ]);
            }

            $vehicle->delete();
        }, 3);

        return ApiResponse::success(data: null, message: 'Kendaraan berhasil dihapus');
    }

    // Memvalidasi nomor polisi per pemilik
    private function validateVehicle(Request $request, ?Vehicle $vehicle = null): array
    {
        if (is_string($request->input('plate_number'))) {
            $request->merge([
                'plate_number' => mb_strtoupper(trim($request->input('plate_number'))),
            ]);
        }

        $unique = Rule::unique('vehicles', 'plate_number')
            ->where('user_id', $request->user()->id);

        if ($vehicle !== null) {
            $unique->ignore($vehicle);
        }

        return $request->validate([
            'user_id' => ['prohibited'],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'plate_number' => ['required', 'string', 'max:20', $unique],
            'production_year' => [
                'sometimes', 'nullable', 'integer', 'min:1900',
                'max:'.ServiceSchedule::today()->year,
            ],
        ]);
    }

    // Menyusun response kendaraan
    private function transform(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'brand' => $vehicle->brand,
            'model' => $vehicle->model,
            'plate_number' => $vehicle->plate_number,
            'production_year' => $vehicle->production_year,
        ];
    }
}

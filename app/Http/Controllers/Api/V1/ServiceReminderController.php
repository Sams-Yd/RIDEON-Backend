<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiPagination;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ServiceRecord;
use App\Models\ServiceReminder;
use App\Models\Vehicle;
use App\Services\ServiceSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceReminderController extends Controller
{
    // Membatasi semua pengingat ke kendaraan milik pengguna
    private function owned(Request $request): Builder
    {
        return ServiceReminder::query()->whereHas(
            'vehicle',
            fn (Builder $query) => $query->where('user_id', $request->user()->id)
        );
    }

    // Menampilkan pengingat dengan filter status kalender
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'vehicle_id' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(['overdue', 'due_today', 'due_soon', 'upcoming'])],
        ]);

        $query = $this->owned($request);
        $threshold = ServiceSchedule::threshold($request->user());
        $today = ServiceSchedule::today();
        $date = $today->toDateString();
        $cutoff = $today->addDays($threshold)->toDateString();

        if (isset($filters['vehicle_id'])) {
            $query->where('vehicle_id', $filters['vehicle_id']);
        }

        match ($filters['status'] ?? null) {
            'overdue' => $query->where('next_service_date', '<', $date),
            'due_today' => $query->where('next_service_date', $date),
            'due_soon' => $query->where('next_service_date', '>', $date)
                ->where('next_service_date', '<=', $cutoff),
            'upcoming' => $query->where('next_service_date', '>', $cutoff),
            default => null,
        };

        $paginator = $query->orderByDesc('next_service_date')->orderByDesc('id')
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 20),
                page: (int) ($filters['page'] ?? 1)
            );

        return ApiPagination::response(
            $paginator,
            fn (ServiceReminder $reminder) => ServiceSchedule::transform($reminder, $threshold)
        );
    }

    // Membuat pengingat tanpa membuat riwayat otomatis
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateReminder($request);

        $reminder = DB::transaction(function () use ($request, $data) {
            $vehicle = $this->lockedVehicle($request, $data['vehicle_id']);
            unset($data['vehicle_id']);

            $reminder = new ServiceReminder($data);
            $reminder->next_service_date = ServiceSchedule::nextDate(
                $data['last_service_date'],
                (int) $data['interval_months']
            );

            return $vehicle->serviceReminders()->save($reminder);
        }, 3);

        return ApiResponse::success(
            data: $this->transform($request, $reminder),
            message: 'Pengingat servis berhasil ditambahkan',
            statusCode: 201
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::success(
            data: $this->transform($request, $this->owned($request)->findOrFail($id))
        );
    }

    // Memperbarui jadwal tanpa memindahkan riwayat ke kendaraan lain
    public function update(Request $request, string $id): JsonResponse
    {
        $reminder = DB::transaction(function () use ($request, $id) {
            $reminder = $this->owned($request)->lockForUpdate()->findOrFail($id);
            $data = $this->validateReminder($request);
            $vehicle = $this->lockedVehicle($request, $data['vehicle_id']);
            $latest = $reminder->serviceRecords()->max('service_date');

            if ($latest !== null && (int) $vehicle->id !== (int) $reminder->vehicle_id) {
                throw ValidationException::withMessages([
                    'vehicle_id' => ['Pengingat dengan riwayat tidak dapat dipindahkan.'],
                ]);
            }

            if ($latest !== null && $data['last_service_date'] < $latest) {
                throw ValidationException::withMessages([
                    'last_service_date' => ['Tanggal tidak boleh sebelum riwayat servis terakhir.'],
                ]);
            }

            unset($data['vehicle_id']);
            $reminder->fill($data);
            $reminder->vehicle()->associate($vehicle);
            $reminder->next_service_date = ServiceSchedule::nextDate(
                $data['last_service_date'],
                (int) $data['interval_months']
            );
            $reminder->save();

            return $reminder->refresh();
        }, 3);

        return ApiResponse::success(
            data: $this->transform($request, $reminder),
            message: 'Pengingat servis berhasil diperbarui'
        );
    }

    // Menolak penghapusan jika riwayat masih tersedia
    public function destroy(Request $request, string $id): JsonResponse
    {
        DB::transaction(function () use ($request, $id) {
            $reminder = $this->owned($request)->lockForUpdate()->findOrFail($id);

            if ($reminder->serviceRecords()->exists()) {
                throw ValidationException::withMessages([
                    'service_reminder' => ['Pengingat masih memiliki riwayat servis.'],
                ]);
            }

            $reminder->delete();
        }, 3);

        return ApiResponse::success(data: null, message: 'Pengingat servis berhasil dihapus');
    }

    // Menyimpan riwayat dan jadwal baru dalam satu transaksi atomik
    public function complete(Request $request, string $id): JsonResponse
    {
        $reminder = DB::transaction(function () use ($request, $id) {
            $reminder = $this->owned($request)->lockForUpdate()->findOrFail($id);
            $data = $request->validate([
                'service_date' => [
                    'required', 'date_format:Y-m-d',
                    'after_or_equal:'.$reminder->last_service_date->format('Y-m-d'),
                    'before_or_equal:'.ServiceSchedule::today()->toDateString(),
                ],
                'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            ]);

            if ($reminder->serviceRecords()->where('service_date', $data['service_date'])->exists()) {
                throw ValidationException::withMessages([
                    'service_date' => ['Servis pada tanggal tersebut sudah dicatat.'],
                ]);
            }

            $reminder->serviceRecords()->create($data);
            $reminder->last_service_date = $data['service_date'];
            $reminder->next_service_date = ServiceSchedule::nextDate(
                $data['service_date'],
                $reminder->interval_months
            );
            $reminder->save();

            return $reminder->refresh();
        }, 3);

        return ApiResponse::success(
            data: $this->transform($request, $reminder),
            message: 'Servis berhasil dicatat'
        );
    }

    // Menampilkan riwayat servis dengan pagination
    public function history(Request $request, string $id): JsonResponse
    {
        $reminder = $this->owned($request)->findOrFail($id);
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $paginator = $reminder->serviceRecords()
            ->orderByDesc('service_date')->orderByDesc('id')
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 20),
                page: (int) ($filters['page'] ?? 1)
            );

        return ApiPagination::response($paginator, fn (ServiceRecord $record) => [
            'id' => $record->id,
            'service_reminder_id' => $record->service_reminder_id,
            'vehicle_id' => $reminder->vehicle_id,
            'service_date' => $record->service_date->format('Y-m-d'),
            'notes' => $record->notes,
        ]);
    }

    // Mengunci kendaraan untuk menjaga konsistensi referensi
    private function lockedVehicle(Request $request, int|string $id): Vehicle
    {
        $vehicle = $request->user()->vehicles()->lockForUpdate()->find($id);

        if ($vehicle === null) {
            throw ValidationException::withMessages([
                'vehicle_id' => ['Kendaraan tidak valid untuk akun ini.'],
            ]);
        }

        return $vehicle;
    }

    // Memvalidasi input pengingat berbasis bulan
    private function validateReminder(Request $request): array
    {
        return $request->validate([
            'user_id' => ['prohibited'],
            'next_service_date' => ['prohibited'],
            'vehicle_id' => ['required', 'integer', 'min:1'],
            'service_type' => ['required', 'string', 'max:100'],
            'last_service_date' => [
                'required', 'date_format:Y-m-d',
                'before_or_equal:'.ServiceSchedule::today()->toDateString(),
            ],
            'interval_months' => ['required', 'integer', 'between:1,60'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
    }

    private function transform(Request $request, ServiceReminder $reminder): array
    {
        return ServiceSchedule::transform(
            $reminder,
            ServiceSchedule::threshold($request->user())
        );
    }
}

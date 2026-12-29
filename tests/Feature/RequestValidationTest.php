<?php

namespace Tests\Feature;

use App\Helpers\ApiResponse;
use App\Http\Requests\BaseApiRequest;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RequestValidationTest extends TestCase
{
    // Menyiapkan route khusus automated testing
    protected function setUp(): void
    {
        parent::setUp();

        Route::post(
            '/api/testing/request-validation',
            function (ValidationProbeRequest $request) {
                return ApiResponse::success(
                    $request->validated(),
                    'Validasi berhasil'
                );
            }
        );

        Route::post(
            '/api/testing/denied-validation',
            function (DeniedValidationProbeRequest $request) {
                return ApiResponse::success(
                    $request->validated()
                );
            }
        );
    }

    // Menguji request dengan data valid
    public function test_valid_request(): void
    {
        $response = $this->postJson(
            '/api/testing/request-validation',
            [
                'name' => 'Samshi',
                'email' => 'driver@example.com',
                'amount' => '150000.00',
            ]
        );

        $response->assertStatus(200)
            ->assertExactJson([
                'success' => true,
                'message' => 'Validasi berhasil',
                'data' => [
                    'name' => 'Samshi',
                    'email' => 'driver@example.com',
                    'amount' => '150000.00',
                ],
            ]);
    }

    // Menguji field wajib yang tidak diisi
    public function test_required_fields_validation(): void
    {
        $response = $this->postJson(
            '/api/testing/request-validation',
            []
        );

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validasi gagal')
            ->assertJsonPath('data', null)
            ->assertJsonPath(
                'errors.email.0',
                'Email wajib diisi.'
            )
            ->assertJsonValidationErrors([
                'name',
                'email',
                'amount',
            ]);
    }

    // Menguji format email yang salah
    public function test_invalid_email_validation(): void
    {
        $this->postJson(
            '/api/testing/request-validation',
            [
                'name' => 'Samshi',
                'email' => 'email-tidak-valid',
                'amount' => '150000.00',
            ]
        )->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    // Menguji nominal tanpa format string desimal
    public function test_invalid_amount_format(): void
    {
        $this->postJson(
            '/api/testing/request-validation',
            [
                'name' => 'Samshi',
                'email' => 'driver@example.com',
                'amount' => 150000,
            ]
        )->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    // Menguji nominal yang bernilai nol
    public function test_invalid_amount_value(): void
    {
        $this->postJson(
            '/api/testing/request-validation',
            [
                'name' => 'Samshi',
                'email' => 'driver@example.com',
                'amount' => '0.00',
            ]
        )->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    // Memastikan field yang tidak divalidasi tidak diteruskan
    public function test_unvalidated_fields_are_excluded(): void
    {
        $this->postJson(
            '/api/testing/request-validation',
            [
                'name' => 'Samshi',
                'email' => 'driver@example.com',
                'amount' => '150000.00',
                'user_id' => 999,
            ]
        )->assertStatus(200)
            ->assertJsonMissingPath('data.user_id');
    }

    // Menguji request yang tidak memiliki izin
    public function test_unauthorized_request(): void
    {
        $this->postJson(
            '/api/testing/denied-validation',
            []
        )->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'Anda tidak memiliki hak akses'
            );
    }
}

// Form Request khusus data dummy pengujian
class ValidationProbeRequest extends BaseApiRequest
{
    // Mengizinkan request pengujian
    public function authorize(): bool
    {
        return true;
    }

    // Menentukan aturan data pengujian
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'amount' => [
                'bail',
                'required',
                'string',
                'numeric',
                'regex:/^\d{1,13}\.\d{2}$/',
                'min:0.01',
            ],
        ];
    }

    // Menentukan nama field pada pesan validasi
    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'amount' => 'Nominal',
        ];
    }
}

// Form Request khusus pengujian hak akses
class DeniedValidationProbeRequest extends ValidationProbeRequest
{
    // Menolak request untuk pengujian error 403
    public function authorize(): bool
    {
        return false;
    }
}

<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\BaseApiRequest;
use Closure;

class ChangePasswordRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Validasi perubahan password pengguna
    public function rules(): array
    {
        $maxBytes = function (
            string $attribute,
            mixed $value,
            Closure $fail
        ): void {
            if (is_string($value) && strlen($value) > 72) {
                $fail('Password maksimal 72 byte.');
            }
        };

        return [
            'current_password' => ['required', 'string', $maxBytes],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                $maxBytes,
            ],
        ];
    }
}

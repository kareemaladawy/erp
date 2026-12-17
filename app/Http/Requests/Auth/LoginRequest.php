<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\DTOs\Auth\LoginData;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:'.FieldLength::EMAIL],
            'password' => ['required', 'string', 'max:'.FieldLength::PASSWORD_MAX],
            'device_name' => ['required', 'string', 'max:'.FieldLength::TOKEN_NAME],
        ];
    }

    public function toData(): LoginData
    {
        return new LoginData(
            email: $this->string('email')->lower()->toString(),
            password: $this->string('password')->toString(),
            deviceName: $this->string('device_name')->toString(),
        );
    }
}

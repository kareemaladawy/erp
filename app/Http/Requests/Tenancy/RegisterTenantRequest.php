<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenancy;

use App\DTOs\Tenancy\RegisterTenantData;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Public signup: no tenant context exists yet (contracts/tenancy.md).
 */
class RegisterTenantRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:'.FieldLength::COMPANY_NAME],
            'admin_name' => ['required', 'string', 'max:'.FieldLength::PERSON_NAME],
            'admin_email' => ['required', 'email', 'max:'.FieldLength::EMAIL, Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:'.FieldLength::PASSWORD_MIN, 'max:'.FieldLength::PASSWORD_MAX],
        ];
    }

    public function toData(): RegisterTenantData
    {
        return new RegisterTenantData(
            companyName: $this->string('company_name')->toString(),
            adminName: $this->string('admin_name')->toString(),
            adminEmail: $this->string('admin_email')->lower()->toString(),
            password: $this->string('password')->toString(),
        );
    }
}

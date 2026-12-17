<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\DTOs\Finance\CreateAccountData;
use App\Enums\AccountType;
use App\Support\CurrentTenant;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(CurrentTenant $currentTenant): array
    {
        return [
            'name' => [
                'required', 'string', 'max:'.FieldLength::ACCOUNT_NAME,
                Rule::unique('accounts', 'name')->where('tenant_id', $currentTenant->id()),
            ],
            'type' => ['required', Rule::enum(AccountType::class)],
        ];
    }

    public function toData(): CreateAccountData
    {
        return new CreateAccountData(
            name: $this->string('name')->toString(),
            type: $this->enum('type', AccountType::class) ?? AccountType::Asset,
        );
    }
}

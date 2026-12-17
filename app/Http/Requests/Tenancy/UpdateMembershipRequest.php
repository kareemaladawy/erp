<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenancy;

use App\DTOs\Tenancy\UpdateMembershipData;
use App\Enums\MembershipRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMembershipRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['sometimes', 'string', Rule::enum(MembershipRole::class)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): UpdateMembershipData
    {
        return new UpdateMembershipData(
            role: $this->enum('role', MembershipRole::class),
            isActive: $this->has('is_active') ? $this->boolean('is_active') : null,
        );
    }
}

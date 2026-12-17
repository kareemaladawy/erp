<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenancy;

use App\DTOs\Tenancy\InviteMemberData;
use App\Enums\MembershipRole;
use App\Services\Tenancy\TenancyService;
use App\Support\FieldLength;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteMembershipRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(TenancyService $tenancy): array
    {
        return [
            'email' => [
                'required',
                'email',
                'max:'.FieldLength::EMAIL,
                // data-model.md § TenantMembership: unique on (tenant_id, user_id);
                // checked with a single EXISTS query before the DB constraint would.
                function (string $attribute, mixed $value, Closure $fail) use ($tenancy): void {
                    if (is_string($value) && $tenancy->isMember(strtolower($value))) {
                        $fail('This user already has a membership in this tenant.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:'.FieldLength::PERSON_NAME],
            'role' => ['required', 'string', Rule::enum(MembershipRole::class)],
        ];
    }

    public function toData(): InviteMemberData
    {
        return new InviteMemberData(
            email: $this->string('email')->lower()->toString(),
            name: $this->string('name')->toString(),
            role: $this->enum('role', MembershipRole::class) ?? MembershipRole::Viewer,
        );
    }
}

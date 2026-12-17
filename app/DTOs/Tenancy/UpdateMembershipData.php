<?php

declare(strict_types=1);

namespace App\DTOs\Tenancy;

use App\Enums\MembershipRole;

/**
 * PATCH semantics: a null field means "leave unchanged".
 */
final readonly class UpdateMembershipData
{
    public function __construct(
        public ?MembershipRole $role,
        public ?bool $isActive,
    ) {}

    /**
     * @return array{role?: MembershipRole, is_active?: bool}
     */
    public function changes(): array
    {
        return array_filter([
            'role' => $this->role,
            'is_active' => $this->isActive,
        ], static fn (mixed $value): bool => $value !== null);
    }
}

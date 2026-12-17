<?php

declare(strict_types=1);

namespace App\DTOs\Tenancy;

use App\Enums\MembershipRole;
use App\Models\TenantMembership;
use JsonSerializable;

final readonly class MembershipData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public MembershipRole $role,
        public bool $isActive,
        public ?UserSummaryData $user,
    ) {}

    /**
     * Includes the user only when the relation was eager loaded, so this
     * never triggers a lazy (N+1) query.
     */
    public static function fromModel(TenantMembership $membership): self
    {
        return new self(
            id: $membership->id,
            role: $membership->role,
            isActive: $membership->is_active,
            user: $membership->relationLoaded('user') ? UserSummaryData::fromModel($membership->user) : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return array_filter([
            'id' => $this->id,
            'role' => $this->role->value,
            'is_active' => $this->isActive,
            'user' => $this->user,
        ], static fn (mixed $value): bool => $value !== null);
    }
}

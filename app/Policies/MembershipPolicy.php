<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Models\User;
use App\Support\CurrentTenant;

/**
 * Membership management is admin-only. Invoked by route-level `can`
 * middleware.
 */
class MembershipPolicy
{
    public function __construct(private readonly CurrentTenant $currentTenant) {}

    public function viewAny(User $user): bool
    {
        return $this->currentTenant->hasRole(MembershipRole::Admin);
    }

    public function invite(User $user): bool
    {
        return $this->currentTenant->hasRole(MembershipRole::Admin);
    }

    public function update(User $user): bool
    {
        return $this->currentTenant->hasRole(MembershipRole::Admin);
    }
}

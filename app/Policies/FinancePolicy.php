<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Models\User;
use App\Support\CurrentTenant;

/**
 * Role checks for finance resources. Invoked by the route-level `can`
 * middleware (routes/api_tenant.php), never from services.
 */
class FinancePolicy
{
    public function __construct(private readonly CurrentTenant $currentTenant) {}

    public function viewAny(User $user): bool
    {
        return $this->currentTenant->check();
    }

    public function view(User $user): bool
    {
        return $this->currentTenant->check();
    }

    public function create(User $user): bool
    {
        return $this->currentTenant->hasRole(MembershipRole::Admin, MembershipRole::Accountant);
    }

    public function update(User $user): bool
    {
        return $this->currentTenant->hasRole(MembershipRole::Admin, MembershipRole::Accountant);
    }

    public function delete(User $user): bool
    {
        return $this->currentTenant->hasRole(MembershipRole::Admin, MembershipRole::Accountant);
    }
}

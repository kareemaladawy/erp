<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\MembershipRole;
use App\Models\Tenant;
use App\Models\TenantMembership;
use RuntimeException;

/**
 * Holder for the tenant resolved for the current request (by the
 * ResolveTenant middleware) or job. Bound as a *scoped* instance so it is
 * reset between requests and between queued jobs on a long-lived worker.
 */
class CurrentTenant
{
    private ?Tenant $tenant = null;

    private ?TenantMembership $membership = null;

    public function set(Tenant $tenant, ?TenantMembership $membership = null): void
    {
        $this->tenant = $tenant;
        $this->membership = $membership;
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }

    public function tenant(): Tenant
    {
        return $this->tenant ?? throw new RuntimeException('No tenant has been resolved for this request.');
    }

    public function membership(): TenantMembership
    {
        return $this->membership ?? throw new RuntimeException('No tenant membership has been resolved for this request.');
    }

    public function id(): int
    {
        return $this->tenant()->id;
    }

    public function role(): MembershipRole
    {
        return $this->membership()->role;
    }

    public function hasRole(MembershipRole ...$roles): bool
    {
        return $this->membership !== null && in_array($this->role(), $roles, true);
    }
}

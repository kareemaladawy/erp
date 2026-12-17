<?php

declare(strict_types=1);

namespace App\Repositories\Tenancy;

use App\DTOs\Shared\ListQuery;
use App\Enums\MembershipRole;
use App\Enums\TenantStatus;
use App\Models\Scopes\TenantScope;
use App\Models\TenantMembership;
use App\Support\Query\ListQueryApplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class MembershipRepository
{
    public function __construct(private readonly ListQueryApplier $listQueryApplier) {}

    public function create(int $tenantId, int $userId, MembershipRole $role): TenantMembership
    {
        return TenantMembership::query()->withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'role' => $role,
            'is_active' => true,
        ]);
    }

    /**
     * Runs before any tenant is resolved, so the tenant scope is lifted
     * explicitly; the user id constraint keeps it safe.
     */
    public function findActiveForUser(int $userId, ?int $tenantId): ?TenantMembership
    {
        return TenantMembership::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->when($tenantId !== null, fn (Builder $query) => $query->where('tenant_id', $tenantId))
            ->whereHas('tenant', fn (Builder $query) => $query->where('status', TenantStatus::Active))
            ->with('tenant')
            ->orderBy('id')
            ->first();
    }

    public function existsForEmail(int $tenantId, string $email): bool
    {
        return TenantMembership::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantId)
            ->whereHas('user', fn (Builder $query) => $query->where('email', $email))
            ->exists();
    }

    /**
     * @return LengthAwarePaginator<int, TenantMembership>
     */
    public function paginate(ListQuery $listQuery): LengthAwarePaginator
    {
        return $this->listQueryApplier->paginate(TenantMembership::query()->with('user'), $listQuery);
    }

    /**
     * @param  array{role?: MembershipRole, is_active?: bool}  $changes
     */
    public function update(TenantMembership $membership, array $changes): TenantMembership
    {
        $membership->update($changes);

        return $membership;
    }

    /**
     * @param  list<MembershipRole>  $roles
     * @return list<int>
     */
    public function activeUserIdsWithRoles(int $tenantId, array $roles): array
    {
        return array_values(TenantMembership::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereIn('role', $roles)
            ->pluck('user_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all());
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\DTOs\Shared\ListQuery;
use App\DTOs\Shared\PaginatedData;
use App\DTOs\Tenancy\InviteMemberData;
use App\DTOs\Tenancy\MembershipData;
use App\DTOs\Tenancy\RegisterTenantData;
use App\DTOs\Tenancy\TenantData;
use App\DTOs\Tenancy\TenantRegistrationData;
use App\DTOs\Tenancy\UpdateMembershipData;
use App\DTOs\Tenancy\UserSummaryData;
use App\Enums\MembershipRole;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Notifications\MembershipInvitationNotification;
use App\Repositories\Tenancy\MembershipRepository;
use App\Repositories\Tenancy\TenantRepository;
use App\Services\Identity\UserService;
use App\Support\CurrentTenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TenancyService
{
    public function __construct(
        private readonly TenantRepository $tenants,
        private readonly MembershipRepository $memberships,
        private readonly UserService $users,
        private readonly CurrentTenant $currentTenant,
    ) {}

    /**
     * FR-001: tenant, admin user and admin membership are created
     * atomically — all three or none.
     */
    public function registerTenant(RegisterTenantData $data): TenantRegistrationData
    {
        [$tenant, $user] = DB::transaction(function () use ($data): array {
            $tenant = $this->tenants->create($data->companyName, TenantStatus::Active);
            $user = $this->users->register($data->adminName, $data->adminEmail, $data->password);
            $this->memberships->create($tenant->id, $user->id, MembershipRole::Admin);

            return [$tenant, $user];
        });

        Log::info('tenancy.tenant.registered', ['registered_tenant_id' => $tenant->id, 'admin_user_id' => $user->id]);

        return new TenantRegistrationData(TenantData::fromModel($tenant), UserSummaryData::fromModel($user));
    }

    public function resolveActiveMembership(User $user, ?int $requestedTenantId): ?TenantMembership
    {
        return $this->memberships->findActiveForUser($user->id, $requestedTenantId);
    }

    public function findActiveTenant(int $tenantId): ?Tenant
    {
        return $this->tenants->findActive($tenantId);
    }

    public function isMember(string $email): bool
    {
        return $this->memberships->existsForEmail($this->currentTenant->id(), $email);
    }

    /**
     * FR-002: user lookup/creation and membership creation are atomic; the
     * invitation email is queued only after the transaction commits.
     */
    public function invite(InviteMemberData $data): MembershipData
    {
        $membership = DB::transaction(function () use ($data): TenantMembership {
            $user = $this->users->findOrCreateInvited($data->name, $data->email);
            $membership = $this->memberships->create($this->currentTenant->id(), $user->id, $data->role);

            return $membership->setRelation('user', $user);
        });

        $membership->user->notify(new MembershipInvitationNotification($this->currentTenant->tenant()->name, $data->role));

        Log::info('tenancy.membership.invited', ['membership_id' => $membership->id, 'role' => $data->role->value]);

        return MembershipData::fromModel($membership);
    }

    public function updateMembership(TenantMembership $membership, UpdateMembershipData $data): MembershipData
    {
        $membership = $this->memberships->update($membership, $data->changes());

        Log::info('tenancy.membership.updated', ['membership_id' => $membership->id, 'changes' => array_keys($data->changes())]);

        return MembershipData::fromModel($membership);
    }

    /**
     * @return PaginatedData<MembershipData>
     */
    public function listMemberships(ListQuery $listQuery): PaginatedData
    {
        return PaginatedData::fromPaginator(
            $this->memberships->paginate($listQuery),
            static fn (TenantMembership $membership): MembershipData => MembershipData::fromModel($membership),
        );
    }

    /**
     * @param  list<MembershipRole>  $roles
     * @return list<User>
     */
    public function activeMembersWithRoles(int $tenantId, array $roles): array
    {
        return $this->users->findMany($this->memberships->activeUserIdsWithRoles($tenantId, $roles));
    }
}

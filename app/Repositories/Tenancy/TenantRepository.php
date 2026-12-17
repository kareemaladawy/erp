<?php

declare(strict_types=1);

namespace App\Repositories\Tenancy;

use App\Enums\TenantStatus;
use App\Models\Tenant;

class TenantRepository
{
    public function create(string $name, TenantStatus $status): Tenant
    {
        return Tenant::query()->create([
            'name' => $name,
            'status' => $status,
        ]);
    }

    public function findActive(int $tenantId): ?Tenant
    {
        return Tenant::query()->whereKey($tenantId)->where('status', TenantStatus::Active)->first();
    }
}

<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Support\CurrentTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Scopes every query for a tenant-owned model to the tenant resolved for
 * the current request. There is no code path that queries a tenant-owned
 * table without this scope applied (research.md §2).
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $currentTenant = app(CurrentTenant::class);

        if ($currentTenant->check()) {
            $builder->where($model->qualifyColumn('tenant_id'), $currentTenant->id());
        }
    }
}

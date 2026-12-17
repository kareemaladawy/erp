<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\NoActiveMembershipException;
use App\Models\User;
use App\Services\Tenancy\TenancyService;
use App\Support\ContextKey;
use App\Support\CurrentTenant;
use App\Support\HttpHeader;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

/**
 * Binds the current tenant from the authenticated user's active membership
 * (research.md §2). Inactive memberships and suspended tenants are rejected
 * here, so deactivation takes effect on the very next request. Runs before
 * route-model binding so bound models are tenant-scoped.
 */
class ResolveTenant
{
    public function __construct(
        private readonly TenancyService $tenancy,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        $requestedTenantId = $request->header(HttpHeader::TENANT_ID);

        $membership = $this->tenancy->resolveActiveMembership(
            $user,
            is_numeric($requestedTenantId) ? (int) $requestedTenantId : null,
        ) ?? throw new NoActiveMembershipException;

        $this->currentTenant->set($membership->tenant, $membership);

        Context::add(ContextKey::TENANT_ID, $membership->tenant_id);
        Context::add(ContextKey::USER_ID, $user->id);

        return $next($request);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\ResourceNotFoundException;
use App\Support\CurrentTenant;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reusable ownership assertion for route-bound models:
 *
 *   - every bound model that has a tenant_id must belong to the current
 *     tenant (defense in depth on top of TenantScope);
 *   - with parameters (`EnsureOwnership::of('purchaseOrder', 'line')`) the
 *     child must belong to the parent through the parent's foreign key
 *     (purchase_order_id), e.g. a line of *this* purchase order.
 *
 * Violations are reported as 404 so existence is never leaked.
 */
class EnsureOwnership
{
    private const string TENANT_COLUMN = 'tenant_id';

    public function __construct(private readonly CurrentTenant $currentTenant) {}

    public static function of(string $parentParameter, string $childParameter): string
    {
        return self::class.':'.$parentParameter.','.$childParameter;
    }

    public function handle(Request $request, Closure $next, ?string $parentParameter = null, ?string $childParameter = null): Response
    {
        $route = $request->route();
        $parameters = $route === null ? [] : $route->parameters();

        foreach ($parameters as $bound) {
            if ($bound instanceof Model && ! $this->belongsToCurrentTenant($bound)) {
                throw new ResourceNotFoundException;
            }
        }

        if ($parentParameter !== null && $childParameter !== null) {
            $parent = $parameters[$parentParameter] ?? null;
            $child = $parameters[$childParameter] ?? null;

            if (! $parent instanceof Model
                || ! $child instanceof Model
                || (int) $child->getAttribute($parent->getForeignKey()) !== (int) $parent->getKey()) {
                throw new ResourceNotFoundException;
            }
        }

        return $next($request);
    }

    private function belongsToCurrentTenant(Model $model): bool
    {
        $tenantId = $model->getAttribute(self::TENANT_COLUMN);

        return $tenantId === null || (int) $tenantId === $this->currentTenant->id();
    }
}

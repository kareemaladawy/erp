<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\RegisterTenantRequest;
use App\Services\Tenancy\TenancyService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class TenantController extends Controller
{
    public function __construct(private readonly TenancyService $tenancy) {}

    /**
     * POST /api/v1/tenants (contracts/tenancy.md) — FR-001.
     */
    public function store(RegisterTenantRequest $request): JsonResponse
    {
        return new JsonResponse($this->tenancy->registerTenant($request->toData()), Response::HTTP_CREATED);
    }
}

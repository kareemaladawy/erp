<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\InviteMembershipRequest;
use App\Http\Requests\Tenancy\ListMembershipsRequest;
use App\Http\Requests\Tenancy\UpdateMembershipRequest;
use App\Models\TenantMembership;
use App\Services\Tenancy\TenancyService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class MembershipController extends Controller
{
    public function __construct(private readonly TenancyService $tenancy) {}

    /**
     * GET /api/v1/memberships (contracts/tenancy.md) — FR-003.
     */
    public function index(ListMembershipsRequest $request): JsonResponse
    {
        return new JsonResponse($this->tenancy->listMemberships($request->toListQuery()), Response::HTTP_OK);
    }

    /**
     * POST /api/v1/memberships (contracts/tenancy.md) — FR-002.
     */
    public function store(InviteMembershipRequest $request): JsonResponse
    {
        return new JsonResponse($this->tenancy->invite($request->toData()), Response::HTTP_CREATED);
    }

    /**
     * PATCH /api/v1/memberships/{membership} (contracts/tenancy.md) — FR-005.
     */
    public function update(UpdateMembershipRequest $request, TenantMembership $membership): JsonResponse
    {
        return new JsonResponse($this->tenancy->updateMembership($membership, $request->toData()), Response::HTTP_OK);
    }
}

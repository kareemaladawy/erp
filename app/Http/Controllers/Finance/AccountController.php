<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreAccountRequest;
use App\Models\Account;
use App\Services\Finance\FinanceService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function __construct(private readonly FinanceService $finance) {}

    /**
     * POST /api/v1/accounts (contracts/finance.md) — FR-014.
     */
    public function store(StoreAccountRequest $request): JsonResponse
    {
        return new JsonResponse($this->finance->createAccount($request->toData()), Response::HTTP_CREATED);
    }

    /**
     * GET /api/v1/accounts/{id} (contracts/finance.md) — FR-018.
     */
    public function show(Account $account): JsonResponse
    {
        return new JsonResponse($this->finance->getAccount($account), Response::HTTP_OK);
    }

    /**
     * DELETE /api/v1/accounts/{id} — FR-019.
     */
    public function destroy(Account $account): JsonResponse
    {
        return new JsonResponse($this->finance->deactivateAccount($account), Response::HTTP_OK);
    }
}

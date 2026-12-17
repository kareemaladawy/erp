<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockMovementRequest;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class StockMovementController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * POST /api/v1/stock-movements (contracts/inventory.md) — FR-010, FR-011.
     */
    public function store(StoreStockMovementRequest $request): JsonResponse
    {
        return new JsonResponse($this->inventory->recordMovement($request->toData()), Response::HTTP_CREATED);
    }
}

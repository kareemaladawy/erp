<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreWarehouseRequest;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class WarehouseController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * POST /api/v1/warehouses (contracts/inventory.md) — FR-008.
     */
    public function store(StoreWarehouseRequest $request): JsonResponse
    {
        return new JsonResponse($this->inventory->createWarehouse($request->toData()), Response::HTTP_CREATED);
    }
}

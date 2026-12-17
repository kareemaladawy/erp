<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ListStockItemsRequest;
use App\Http\Requests\Inventory\StoreStockItemRequest;
use App\Models\StockItem;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class StockItemController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * GET /api/v1/stock-items (contracts/inventory.md).
     */
    public function index(ListStockItemsRequest $request): JsonResponse
    {
        return new JsonResponse($this->inventory->listStockItems($request->toListQuery()), Response::HTTP_OK);
    }

    /**
     * GET /api/v1/stock-items/{id} (contracts/inventory.md).
     */
    public function show(StockItem $stockItem): JsonResponse
    {
        return new JsonResponse($this->inventory->getStockItem($stockItem), Response::HTTP_OK);
    }

    /**
     * POST /api/v1/stock-items (contracts/inventory.md) — FR-007.
     */
    public function store(StoreStockItemRequest $request): JsonResponse
    {
        return new JsonResponse($this->inventory->createStockItem($request->toData()), Response::HTTP_CREATED);
    }

    /**
     * DELETE /api/v1/stock-items/{id} (contracts/inventory.md) — FR-013.
     */
    public function destroy(StockItem $stockItem): JsonResponse
    {
        return new JsonResponse($this->inventory->deactivateStockItem($stockItem), Response::HTTP_OK);
    }
}

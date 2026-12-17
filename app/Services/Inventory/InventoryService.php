<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\DTOs\Inventory\CreateStockItemData;
use App\DTOs\Inventory\CreateWarehouseData;
use App\DTOs\Inventory\RecordStockMovementData;
use App\DTOs\Inventory\StockItemData;
use App\DTOs\Inventory\StockMovementData;
use App\DTOs\Inventory\WarehouseData;
use App\DTOs\Shared\ListQuery;
use App\DTOs\Shared\PaginatedData;
use App\Enums\CacheNamespace;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\ResourceNotFoundException;
use App\Jobs\Inventory\CheckLowStock;
use App\Models\StockItem;
use App\Repositories\Inventory\StockItemRepository;
use App\Repositories\Inventory\StockMovementRepository;
use App\Repositories\Inventory\WarehouseRepository;
use App\Services\Cache\TenantCache;
use App\Support\CurrentTenant;
use App\Support\CurrentUser;
use App\Support\Duration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    private const int CACHE_TTL_MINUTES = 10;

    public function __construct(
        private readonly StockItemRepository $stockItems,
        private readonly WarehouseRepository $warehouses,
        private readonly StockMovementRepository $movements,
        private readonly TenantCache $cache,
        private readonly CurrentTenant $currentTenant,
        private readonly CurrentUser $currentUser,
    ) {}

    public function createStockItem(CreateStockItemData $data): StockItemData
    {
        $item = $this->stockItems->create($this->currentTenant->id(), $data);
        $this->cache->invalidate(CacheNamespace::StockItems);

        return StockItemData::fromModel($item, onHandTotal: 0);
    }

    public function getStockItem(StockItem $item): StockItemData
    {
        return $this->cache->remember(
            CacheNamespace::StockItems,
            "item:{$item->id}",
            Duration::minutes(self::CACHE_TTL_MINUTES),
            fn (): StockItemData => StockItemData::fromModel($item, $this->movements->onHandTotal($item->id)),
        );
    }

    /**
     * Two queries per page regardless of page size: the items, then one
     * grouped aggregate for all their on-hand totals (no N+1).
     *
     * @return PaginatedData<StockItemData>
     */
    public function listStockItems(ListQuery $listQuery): PaginatedData
    {
        return $this->cache->remember(
            CacheNamespace::StockItems,
            "list:{$listQuery->fingerprint()}",
            Duration::minutes(self::CACHE_TTL_MINUTES),
            function () use ($listQuery): PaginatedData {
                $page = $this->stockItems->paginate($listQuery);
                $ids = array_map(static fn (StockItem $item): int => $item->id, $page->items());
                $onHand = $this->movements->onHandTotals($ids);

                return PaginatedData::fromPaginator(
                    $page,
                    static fn (StockItem $item): StockItemData => StockItemData::fromModel($item, $onHand[$item->id] ?? 0),
                );
            },
        );
    }

    /**
     * FR-013: deactivates rather than deletes, keeping movement history.
     */
    public function deactivateStockItem(StockItem $item): StockItemData
    {
        $item = $this->stockItems->deactivate($item);
        $this->cache->invalidate(CacheNamespace::StockItems);

        return StockItemData::fromModel($item, $this->movements->onHandTotal($item->id));
    }

    public function createWarehouse(CreateWarehouseData $data): WarehouseData
    {
        return WarehouseData::fromModel($this->warehouses->create($this->currentTenant->id(), $data));
    }

    /**
     * FR-010/FR-011: an issue or the outgoing leg of a transfer must not
     * take on-hand below zero at the source. The stock item row lock
     * serializes concurrent movements of the same item.
     *
     * @throws InsufficientStockException
     */
    public function recordMovement(RecordStockMovementData $data): StockMovementData
    {
        $movement = DB::transaction(function () use ($data) {
            $item = $this->stockItems->findForUpdate($data->stockItemId) ?? throw new ResourceNotFoundException;

            if ($data->type->requiresSourceWarehouse()) {
                $available = $this->movements->onHandAt($item->id, (int) $data->fromWarehouseId);

                if ($available < $data->quantity) {
                    throw new InsufficientStockException($available);
                }
            }

            $movement = $this->movements->create($this->currentTenant->id(), $this->currentUser->id(), $data);

            $this->cache->invalidate(CacheNamespace::StockItems);

            if ($data->type->requiresSourceWarehouse() && $item->low_stock_threshold !== null) {
                CheckLowStock::dispatch($this->currentTenant->id(), $item->id)->afterCommit();
            }

            return $movement;
        });

        Log::info('inventory.movement.recorded', [
            'movement_id' => $movement->id,
            'stock_item_id' => $data->stockItemId,
            'type' => $data->type->value,
            'quantity' => $data->quantity,
        ]);

        return StockMovementData::fromModel($movement);
    }

    /**
     * Used by the low-stock job (and anything else that needs a fresh,
     * uncached figure).
     */
    public function freshStockItem(int $stockItemId): ?StockItemData
    {
        $item = $this->stockItems->find($stockItemId);

        return $item === null ? null : StockItemData::fromModel($item, $this->movements->onHandTotal($item->id));
    }
}

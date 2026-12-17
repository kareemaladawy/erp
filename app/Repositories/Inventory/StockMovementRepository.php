<?php

declare(strict_types=1);

namespace App\Repositories\Inventory;

use App\DTOs\Inventory\RecordStockMovementData;
use App\Models\StockMovement;

/**
 * On-hand quantities are derived from movements with SQL aggregates
 * (indexed by stock_item_id + warehouse), never by loading movement rows
 * into PHP.
 */
class StockMovementRepository
{
    public function create(int $tenantId, int $performedByUserId, RecordStockMovementData $data): StockMovement
    {
        return StockMovement::query()->create([
            'tenant_id' => $tenantId,
            'stock_item_id' => $data->stockItemId,
            'type' => $data->type,
            'quantity' => $data->quantity,
            'from_warehouse_id' => $data->fromWarehouseId,
            'to_warehouse_id' => $data->toWarehouseId,
            'source_reference' => $data->sourceReference,
            'performed_by_user_id' => $performedByUserId,
        ]);
    }

    /**
     * Total on-hand per item across all warehouses, in one grouped query.
     *
     * @param  list<int>  $stockItemIds
     * @return array<int, int> stock_item_id => quantity (items without movements are absent)
     */
    public function onHandTotals(array $stockItemIds): array
    {
        if ($stockItemIds === []) {
            return [];
        }

        return StockMovement::query()
            ->selectRaw(
                'stock_item_id, '
                .'SUM(CASE WHEN to_warehouse_id IS NOT NULL THEN quantity ELSE 0 END) '
                .'- SUM(CASE WHEN from_warehouse_id IS NOT NULL THEN quantity ELSE 0 END) AS on_hand'
            )
            ->whereIn('stock_item_id', $stockItemIds)
            ->groupBy('stock_item_id')
            ->toBase()
            ->get()
            ->mapWithKeys(static fn (object $row): array => [(int) $row->stock_item_id => (int) $row->on_hand])
            ->all();
    }

    public function onHandTotal(int $stockItemId): int
    {
        return $this->onHandTotals([$stockItemId])[$stockItemId] ?? 0;
    }

    public function onHandAt(int $stockItemId, int $warehouseId): int
    {
        $incoming = (int) StockMovement::query()
            ->where('stock_item_id', $stockItemId)
            ->where('to_warehouse_id', $warehouseId)
            ->sum('quantity');

        $outgoing = (int) StockMovement::query()
            ->where('stock_item_id', $stockItemId)
            ->where('from_warehouse_id', $warehouseId)
            ->sum('quantity');

        return $incoming - $outgoing;
    }
}

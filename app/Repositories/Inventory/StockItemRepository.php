<?php

declare(strict_types=1);

namespace App\Repositories\Inventory;

use App\DTOs\Inventory\CreateStockItemData;
use App\DTOs\Shared\ListQuery;
use App\Models\StockItem;
use App\Support\Query\ListQueryApplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StockItemRepository
{
    public function __construct(private readonly ListQueryApplier $listQueryApplier) {}

    public function create(int $tenantId, CreateStockItemData $data): StockItem
    {
        return StockItem::query()->create([
            'tenant_id' => $tenantId,
            'code' => $data->code,
            'description' => $data->description,
            'unit_of_measure' => $data->unitOfMeasure,
            'low_stock_threshold' => $data->lowStockThreshold,
            'is_active' => true,
        ]);
    }

    public function find(int $id): ?StockItem
    {
        return StockItem::query()->find($id);
    }

    /**
     * Row lock that serializes concurrent movements of the same item.
     */
    public function findForUpdate(int $id): ?StockItem
    {
        return StockItem::query()->lockForUpdate()->find($id);
    }

    /**
     * @return LengthAwarePaginator<int, StockItem>
     */
    public function paginate(ListQuery $listQuery): LengthAwarePaginator
    {
        return $this->listQueryApplier->paginate(StockItem::query(), $listQuery);
    }

    public function deactivate(StockItem $item): StockItem
    {
        $item->update(['is_active' => false]);

        return $item;
    }
}

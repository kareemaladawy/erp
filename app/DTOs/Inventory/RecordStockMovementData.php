<?php

declare(strict_types=1);

namespace App\DTOs\Inventory;

use App\Enums\StockMovementType;

final readonly class RecordStockMovementData
{
    public function __construct(
        public StockMovementType $type,
        public int $stockItemId,
        public int $quantity,
        public ?int $fromWarehouseId,
        public ?int $toWarehouseId,
        public ?string $sourceReference,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

final readonly class PurchaseOrderLineInputData
{
    public function __construct(
        public int $stockItemId,
        public int $orderedQuantity,
        public int $unitPriceMinorUnits,
        public int $destinationWarehouseId,
    ) {}

    public function lineTotalMinorUnits(): int
    {
        return $this->orderedQuantity * $this->unitPriceMinorUnits;
    }
}

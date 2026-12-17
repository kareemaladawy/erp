<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

use App\Models\PurchaseOrderLine;
use JsonSerializable;

final readonly class PurchaseOrderLineData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public int $stockItemId,
        public int $orderedQuantity,
        public int $receivedQuantity,
        public int $unitPriceMinorUnits,
        public int $destinationWarehouseId,
    ) {}

    public static function fromModel(PurchaseOrderLine $line): self
    {
        return new self(
            id: $line->id,
            stockItemId: $line->stock_item_id,
            orderedQuantity: $line->ordered_quantity,
            receivedQuantity: $line->received_quantity,
            unitPriceMinorUnits: $line->unit_price_minor_units,
            destinationWarehouseId: $line->destination_warehouse_id,
        );
    }

    /**
     * @return array<string, int>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'stock_item_id' => $this->stockItemId,
            'ordered_quantity' => $this->orderedQuantity,
            'received_quantity' => $this->receivedQuantity,
            'unit_price_minor_units' => $this->unitPriceMinorUnits,
            'destination_warehouse_id' => $this->destinationWarehouseId,
        ];
    }
}

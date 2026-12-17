<?php

declare(strict_types=1);

namespace App\DTOs\Inventory;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use JsonSerializable;

final readonly class StockMovementData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public StockMovementType $type,
        public int $quantity,
        public ?int $fromWarehouseId,
        public ?int $toWarehouseId,
    ) {}

    public static function fromModel(StockMovement $movement): self
    {
        return new self(
            id: $movement->id,
            type: $movement->type,
            quantity: $movement->quantity,
            fromWarehouseId: $movement->from_warehouse_id,
            toWarehouseId: $movement->to_warehouse_id,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'quantity' => $this->quantity,
            'from_warehouse_id' => $this->fromWarehouseId,
            'to_warehouse_id' => $this->toWarehouseId,
        ];
    }
}

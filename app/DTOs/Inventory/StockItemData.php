<?php

declare(strict_types=1);

namespace App\DTOs\Inventory;

use App\Models\StockItem;
use JsonSerializable;

final readonly class StockItemData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $code,
        public string $description,
        public string $unitOfMeasure,
        public ?int $lowStockThreshold,
        public bool $isActive,
        public int $onHandTotal,
    ) {}

    public static function fromModel(StockItem $item, int $onHandTotal): self
    {
        return new self(
            id: $item->id,
            code: $item->code,
            description: $item->description,
            unitOfMeasure: $item->unit_of_measure,
            lowStockThreshold: $item->low_stock_threshold,
            isActive: $item->is_active,
            onHandTotal: $onHandTotal,
        );
    }

    public function isLowStock(): bool
    {
        return $this->lowStockThreshold !== null && $this->onHandTotal < $this->lowStockThreshold;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'description' => $this->description,
            'unit_of_measure' => $this->unitOfMeasure,
            'low_stock_threshold' => $this->lowStockThreshold,
            'is_active' => $this->isActive,
            'on_hand_total' => $this->onHandTotal,
            'low_stock' => $this->isLowStock(),
        ];
    }
}

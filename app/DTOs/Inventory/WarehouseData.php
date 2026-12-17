<?php

declare(strict_types=1);

namespace App\DTOs\Inventory;

use App\Models\Warehouse;
use JsonSerializable;

final readonly class WarehouseData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $isActive,
    ) {}

    public static function fromModel(Warehouse $warehouse): self
    {
        return new self($warehouse->id, $warehouse->name, $warehouse->is_active);
    }

    /**
     * @return array{id: int, name: string, is_active: bool}
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'is_active' => $this->isActive];
    }
}

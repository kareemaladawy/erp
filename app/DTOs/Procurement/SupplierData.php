<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

use App\Models\Supplier;
use JsonSerializable;

final readonly class SupplierData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $isActive,
    ) {}

    public static function fromModel(Supplier $supplier): self
    {
        return new self($supplier->id, $supplier->name, $supplier->is_active);
    }

    /**
     * @return array{id: int, name: string, is_active: bool}
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'is_active' => $this->isActive];
    }
}

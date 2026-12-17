<?php

declare(strict_types=1);

namespace App\DTOs\Inventory;

final readonly class CreateStockItemData
{
    public function __construct(
        public string $code,
        public string $description,
        public string $unitOfMeasure,
        public ?int $lowStockThreshold,
    ) {}
}

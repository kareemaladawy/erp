<?php

declare(strict_types=1);

namespace App\DTOs\Inventory;

final readonly class CreateWarehouseData
{
    public function __construct(
        public string $name,
    ) {}
}

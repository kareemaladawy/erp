<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

final readonly class CreateSupplierData
{
    public function __construct(
        public string $name,
    ) {}
}

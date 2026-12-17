<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

final readonly class RecordReceiptData
{
    public function __construct(
        public int $quantity,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

final readonly class CreatePurchaseOrderData
{
    /**
     * @param  list<PurchaseOrderLineInputData>  $lines
     */
    public function __construct(
        public int $supplierId,
        public array $lines,
    ) {}

    public function totalAmountMinorUnits(): int
    {
        return array_sum(array_map(
            static fn (PurchaseOrderLineInputData $line): int => $line->lineTotalMinorUnits(),
            $this->lines,
        ));
    }
}

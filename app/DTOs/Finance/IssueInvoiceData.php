<?php

declare(strict_types=1);

namespace App\DTOs\Finance;

use App\Enums\InvoiceDirection;

final readonly class IssueInvoiceData
{
    public function __construct(
        public InvoiceDirection $direction,
        public string $counterpartyName,
        public int $totalAmountMinorUnits,
    ) {}
}

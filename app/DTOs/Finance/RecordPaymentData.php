<?php

declare(strict_types=1);

namespace App\DTOs\Finance;

final readonly class RecordPaymentData
{
    public function __construct(
        public int $amountMinorUnits,
    ) {}
}

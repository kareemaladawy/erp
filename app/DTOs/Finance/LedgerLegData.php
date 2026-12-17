<?php

declare(strict_types=1);

namespace App\DTOs\Finance;

use Illuminate\Database\Eloquent\Model;

/**
 * One leg of a balanced ledger posting: positive = debit, negative = credit.
 */
final readonly class LedgerLegData
{
    public function __construct(
        public int $accountId,
        public int $amountMinorUnits,
        public Model $reference,
    ) {}
}

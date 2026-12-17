<?php

declare(strict_types=1);

namespace App\Repositories\Finance;

use App\DTOs\Finance\LedgerLegData;
use App\Models\LedgerEntry;

class LedgerEntryRepository
{
    /**
     * Inserts all legs of one posting in a single statement.
     *
     * @param  list<LedgerLegData>  $legs
     */
    public function insertMany(int $tenantId, array $legs): void
    {
        $now = now();

        LedgerEntry::query()->insert(array_map(static fn (LedgerLegData $leg): array => [
            'tenant_id' => $tenantId,
            'account_id' => $leg->accountId,
            'amount_minor_units' => $leg->amountMinorUnits,
            'reference_type' => $leg->reference->getMorphClass(),
            'reference_id' => $leg->reference->getKey(),
            'created_at' => $now,
        ], $legs));
    }

    public function balanceOf(int $accountId): int
    {
        return (int) LedgerEntry::query()->where('account_id', $accountId)->sum('amount_minor_units');
    }

    public function sumForTenant(): int
    {
        return (int) LedgerEntry::query()->sum('amount_minor_units');
    }
}

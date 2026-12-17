<?php

declare(strict_types=1);

namespace App\Repositories\Finance;

use App\DTOs\Finance\CreateAccountData;
use App\Enums\SystemAccount;
use App\Models\Account;

class AccountRepository
{
    public function create(int $tenantId, CreateAccountData $data): Account
    {
        return Account::query()->create([
            'tenant_id' => $tenantId,
            'name' => $data->name,
            'type' => $data->type,
            'is_active' => true,
        ]);
    }

    /**
     * Race-safe: the unique (tenant_id, name) index plus createOrFirst()
     * (which uses a savepoint inside transactions) guarantees exactly one
     * row per system account even under concurrent first use.
     */
    public function findOrCreateSystemAccount(int $tenantId, SystemAccount $systemAccount): Account
    {
        return Account::query()->createOrFirst(
            ['tenant_id' => $tenantId, 'name' => $systemAccount->value],
            ['type' => $systemAccount->type(), 'is_active' => true],
        );
    }

    public function deactivate(Account $account): Account
    {
        $account->update(['is_active' => false]);

        return $account;
    }
}

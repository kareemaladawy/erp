<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\Account;
use Laravel\Sanctum\Sanctum;

test('issuing an invoice creates a balanced ledger entry set and updates the receivable account balance', function (): void {
    [, $admin] = createTenantWithUser(MembershipRole::Admin);
    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/invoices', [
        'direction' => 'receivable',
        'counterparty_name' => 'Big Customer Inc',
        'total_amount_minor_units' => 150000,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('status', 'outstanding');
    $response->assertJsonPath('outstanding_amount_minor_units', 150000);

    $receivable = Account::where('name', 'Accounts Receivable')->firstOrFail();
    expect(accountBalance($receivable))->toBe(150000);

    $revenue = Account::where('name', 'Sales Revenue')->firstOrFail();
    expect(accountBalance($revenue))->toBe(-150000);
});

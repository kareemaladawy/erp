<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\Account;
use Laravel\Sanctum\Sanctum;

test('recording a payment returns the payment with the updated invoice, reduces its outstanding balance and increases the cash account balance', function (): void {
    [, $admin] = createTenantWithUser(MembershipRole::Admin);
    Sanctum::actingAs($admin);

    $invoiceId = $this->postJson('/api/v1/invoices', [
        'direction' => 'receivable',
        'counterparty_name' => 'Big Customer Inc',
        'total_amount_minor_units' => 150000,
    ])->json('id');

    $response = $this->postJson("/api/v1/invoices/{$invoiceId}/payments", [
        'amount_minor_units' => 50000,
    ]);

    $response->assertCreated()
        ->assertJsonPath('amount_minor_units', 50000)
        ->assertJsonPath('invoice.id', $invoiceId)
        ->assertJsonPath('invoice.outstanding_amount_minor_units', 100000)
        ->assertJsonPath('invoice.status', 'partially_paid');

    $this->getJson("/api/v1/invoices/{$invoiceId}")
        ->assertOk()
        ->assertJsonPath('outstanding_amount_minor_units', 100000)
        ->assertJsonPath('status', 'partially_paid');

    $cash = Account::where('name', 'Cash')->firstOrFail();
    expect(accountBalance($cash))->toBe(50000);
});

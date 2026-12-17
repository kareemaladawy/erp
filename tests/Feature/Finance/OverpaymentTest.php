<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Enums\MembershipRole;
use Laravel\Sanctum\Sanctum;

test('a payment exceeding the outstanding balance is rejected with the correct outstanding amount reported', function (): void {
    [, $admin] = createTenantWithUser(MembershipRole::Admin);
    Sanctum::actingAs($admin);

    $invoiceId = $this->postJson('/api/v1/invoices', [
        'direction' => 'receivable',
        'counterparty_name' => 'Big Customer Inc',
        'total_amount_minor_units' => 50000,
    ])->json('id');

    $response = $this->postJson("/api/v1/invoices/{$invoiceId}/payments", [
        'amount_minor_units' => 60000,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonPath('error.code', ErrorCode::Overpayment->value);
    $response->assertJsonPath('error.details.outstanding_amount_minor_units', 50000);
});

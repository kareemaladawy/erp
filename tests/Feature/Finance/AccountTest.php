<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\Account;
use Laravel\Sanctum\Sanctum;

test('creating an account starts with a zero balance', function (): void {
    [, $admin] = createTenantWithUser(MembershipRole::Admin);
    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/accounts', [
        'name' => 'Accounts Receivable',
        'type' => 'asset',
    ]);

    $response->assertCreated();
    $response->assertJsonPath('balance_minor_units', 0);
});

test('deactivating an account sets is_active to false instead of deleting it', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $account = Account::factory()->for($tenant)->create(['is_active' => true]);

    Sanctum::actingAs($admin);

    $response = $this->deleteJson("/api/v1/accounts/{$account->id}");

    $response->assertOk();
    $response->assertJsonPath('is_active', false);

    expect($account->fresh()->is_active)->toBeFalse();
});

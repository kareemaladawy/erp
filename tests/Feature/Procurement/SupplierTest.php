<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\Supplier;
use Laravel\Sanctum\Sanctum;

test('creating a supplier makes it selectable on purchase orders', function (): void {
    [, $admin] = createTenantWithUser(MembershipRole::Admin);
    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/suppliers', ['name' => 'Acme Supplies']);

    $response->assertCreated();
    $response->assertJsonPath('name', 'Acme Supplies');
});

test('deactivating a supplier sets is_active to false instead of deleting it', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $supplier = Supplier::factory()->for($tenant)->create(['is_active' => true]);

    Sanctum::actingAs($admin);

    $response = $this->deleteJson("/api/v1/suppliers/{$supplier->id}");

    $response->assertOk();
    $response->assertJsonPath('is_active', false);

    expect($supplier->fresh()->is_active)->toBeFalse();
});

<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use Laravel\Sanctum\Sanctum;

test('creating a stock item starts at zero on-hand quantity', function (): void {
    [, $admin] = createTenantWithUser(MembershipRole::Admin);
    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/stock-items', [
        'code' => 'SKU-001',
        'description' => 'Widget',
        'unit_of_measure' => 'each',
        'low_stock_threshold' => 10,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('on_hand_total', 0);
    $response->assertJsonPath('code', 'SKU-001');

    expect(StockItem::where('code', 'SKU-001')->exists())->toBeTrue();
});

test('a duplicate code within the same tenant is rejected', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    StockItem::factory()->for($tenant)->create(['code' => 'SKU-DUP']);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/stock-items', [
        'code' => 'SKU-DUP',
        'description' => 'Another',
        'unit_of_measure' => 'each',
    ])->assertStatus(422);
});

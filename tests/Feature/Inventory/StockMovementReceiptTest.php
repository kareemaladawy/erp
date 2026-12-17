<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('recording a receipt increases on-hand quantity at the destination warehouse', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/stock-movements', [
        'type' => 'receipt',
        'stock_item_id' => $item->id,
        'to_warehouse_id' => $warehouse->id,
        'quantity' => 50,
    ]);

    $response->assertCreated();

    $this->getJson("/api/v1/stock-items/{$item->id}")
        ->assertOk()
        ->assertJsonPath('on_hand_total', 50);
});

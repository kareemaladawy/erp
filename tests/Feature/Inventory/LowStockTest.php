<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('total on-hand quantity below the low-stock threshold flags the item', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $item = StockItem::factory()->for($tenant)->create(['low_stock_threshold' => 10]);
    $warehouse = Warehouse::factory()->for($tenant)->create();

    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create([
        'type' => 'receipt',
        'to_warehouse_id' => $warehouse->id,
        'quantity' => 5,
    ]);

    Sanctum::actingAs($admin);

    $this->getJson("/api/v1/stock-items/{$item->id}")
        ->assertOk()
        ->assertJsonPath('low_stock', true);
});

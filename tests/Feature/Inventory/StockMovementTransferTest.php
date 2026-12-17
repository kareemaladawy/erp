<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('a transfer decreases the source and increases the destination warehouse quantity', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $item = StockItem::factory()->for($tenant)->create();
    $warehouseA = Warehouse::factory()->for($tenant)->create();
    $warehouseB = Warehouse::factory()->for($tenant)->create();

    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create([
        'type' => 'receipt',
        'to_warehouse_id' => $warehouseA->id,
        'quantity' => 30,
    ]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/stock-movements', [
        'type' => 'transfer',
        'stock_item_id' => $item->id,
        'from_warehouse_id' => $warehouseA->id,
        'to_warehouse_id' => $warehouseB->id,
        'quantity' => 10,
    ])->assertCreated();

    expect(onHandAt($item, $warehouseA))->toBe(20);
    expect(onHandAt($item, $warehouseB))->toBe(10);
});

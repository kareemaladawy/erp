<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('a deactivated stock item cannot be selected on a new purchase order', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $supplier = Supplier::factory()->for($tenant)->create();
    $item = StockItem::factory()->for($tenant)->create(['is_active' => false]);
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/purchase-orders', [
        'supplier_id' => $supplier->id,
        'lines' => [[
            'stock_item_id' => $item->id,
            'ordered_quantity' => 10,
            'unit_price_minor_units' => 100,
            'destination_warehouse_id' => $warehouse->id,
        ]],
    ]);

    $response->assertStatus(422);
});

test('a deactivated stock item remains valid on an already-open purchase order', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $supplier = Supplier::factory()->for($tenant)->create();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $po = $this->postJson('/api/v1/purchase-orders', [
        'supplier_id' => $supplier->id,
        'lines' => [[
            'stock_item_id' => $item->id,
            'ordered_quantity' => 10,
            'unit_price_minor_units' => 100,
            'destination_warehouse_id' => $warehouse->id,
        ]],
    ])->json();

    $item->update(['is_active' => false]);

    $lineId = $po['lines'][0]['id'];

    $this->postJson("/api/v1/purchase-orders/{$po['id']}/lines/{$lineId}/receipts", [
        'quantity' => 10,
    ])->assertCreated();
});

<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('a partial receipt returns the updated line, order status and stock movement, and keeps the order open', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $supplier = Supplier::factory()->for($tenant)->create();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $po = $this->postJson('/api/v1/purchase-orders', [
        'supplier_id' => $supplier->id,
        'lines' => [[
            'stock_item_id' => $item->id,
            'ordered_quantity' => 100,
            'unit_price_minor_units' => 200,
            'destination_warehouse_id' => $warehouse->id,
        ]],
    ])->json();

    $lineId = $po['lines'][0]['id'];

    $response = $this->postJson("/api/v1/purchase-orders/{$po['id']}/lines/{$lineId}/receipts", [
        'quantity' => 60,
    ]);

    $response->assertCreated()
        ->assertJsonPath('line.id', $lineId)
        ->assertJsonPath('line.received_quantity', 60)
        ->assertJsonPath('purchase_order.id', $po['id'])
        ->assertJsonPath('purchase_order.status', 'partially_received')
        ->assertJsonPath('stock_movement.type', 'receipt')
        ->assertJsonPath('stock_movement.quantity', 60)
        ->assertJsonPath('stock_movement.to_warehouse_id', $warehouse->id);

    $this->getJson("/api/v1/purchase-orders/{$po['id']}")
        ->assertOk()
        ->assertJsonPath('status', 'partially_received');

    expect(onHandAt($item, $warehouse))->toBe(60);
});

<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('a full receipt marks the line received, increases stock, and closes the order', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $supplier = Supplier::factory()->for($tenant)->create();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $po = $this->postJson('/api/v1/purchase-orders', [
        'supplier_id' => $supplier->id,
        'lines' => [[
            'stock_item_id' => $item->id,
            'ordered_quantity' => 50,
            'unit_price_minor_units' => 200,
            'destination_warehouse_id' => $warehouse->id,
        ]],
    ])->json();

    $lineId = $po['lines'][0]['id'];

    $response = $this->postJson("/api/v1/purchase-orders/{$po['id']}/lines/{$lineId}/receipts", [
        'quantity' => 50,
    ]);

    $response->assertCreated();

    $this->getJson("/api/v1/purchase-orders/{$po['id']}")
        ->assertOk()
        ->assertJsonPath('status', 'closed');

    expect(onHandAt($item, $warehouse))->toBe(50);
});

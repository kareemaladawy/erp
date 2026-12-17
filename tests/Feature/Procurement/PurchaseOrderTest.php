<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('raising a purchase order with line items computes the correct total and starts open', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $supplier = Supplier::factory()->for($tenant)->create();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/purchase-orders', [
        'supplier_id' => $supplier->id,
        'lines' => [
            [
                'stock_item_id' => $item->id,
                'ordered_quantity' => 100,
                'unit_price_minor_units' => 500,
                'destination_warehouse_id' => $warehouse->id,
            ],
        ],
    ]);

    $response->assertCreated();
    $response->assertJsonPath('status', 'open');
    $response->assertJsonPath('total_amount_minor_units', 50000);
});

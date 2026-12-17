<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('receiving more than the remaining ordered quantity is rejected', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $supplier = Supplier::factory()->for($tenant)->create();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $po = $this->postJson('/api/v1/purchase-orders', [
        'supplier_id' => $supplier->id,
        'lines' => [[
            'stock_item_id' => $item->id,
            'ordered_quantity' => 20,
            'unit_price_minor_units' => 200,
            'destination_warehouse_id' => $warehouse->id,
        ]],
    ])->json();

    $lineId = $po['lines'][0]['id'];

    $response = $this->postJson("/api/v1/purchase-orders/{$po['id']}/lines/{$lineId}/receipts", [
        'quantity' => 25,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonPath('error.code', ErrorCode::OverReceipt->value);
    $response->assertJsonPath('error.details.remaining_quantity', 20);
});

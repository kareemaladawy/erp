<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('a receipt for a line that belongs to a different purchase order is not found', function (): void {
    [$tenant, $admin] = createTenantWithUser();
    $orderA = PurchaseOrder::factory()->for($tenant)->for(Supplier::factory()->for($tenant))->create(['created_by_user_id' => $admin->id]);
    $orderB = PurchaseOrder::factory()->for($tenant)->for(Supplier::factory()->for($tenant))->create(['created_by_user_id' => $admin->id]);
    $lineOfB = PurchaseOrderLine::factory()->for($tenant)->for($orderB)->create([
        'stock_item_id' => StockItem::factory()->for($tenant),
        'destination_warehouse_id' => Warehouse::factory()->for($tenant),
        'ordered_quantity' => 10,
    ]);

    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/purchase-orders/{$orderA->id}/lines/{$lineOfB->id}/receipts", ['quantity' => 1])
        ->assertNotFound()
        ->assertJsonPath('error.code', ErrorCode::ResourceNotFound->value);

    expect($lineOfB->fresh()->received_quantity)->toBe(0);
});

test('a line of another tenant cannot be received through an own purchase order', function (): void {
    [$tenantA, $adminA] = createTenantWithUser();
    [$tenantB, $adminB] = createTenantWithUser();
    $ownOrder = PurchaseOrder::factory()->for($tenantA)->for(Supplier::factory()->for($tenantA))->create(['created_by_user_id' => $adminA->id]);
    $foreignOrder = PurchaseOrder::factory()->for($tenantB)->for(Supplier::factory()->for($tenantB))->create(['created_by_user_id' => $adminB->id]);
    $foreignLine = PurchaseOrderLine::factory()->for($tenantB)->for($foreignOrder)->create([
        'stock_item_id' => StockItem::factory()->for($tenantB),
        'destination_warehouse_id' => Warehouse::factory()->for($tenantB),
    ]);

    Sanctum::actingAs($adminA);

    $this->postJson("/api/v1/purchase-orders/{$ownOrder->id}/lines/{$foreignLine->id}/receipts", ['quantity' => 1])
        ->assertNotFound();
});

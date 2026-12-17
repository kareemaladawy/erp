<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('an issue exceeding on-hand quantity is rejected with the available quantity reported', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create([
        'type' => 'receipt',
        'to_warehouse_id' => $warehouse->id,
        'quantity' => 5,
    ]);

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/stock-movements', [
        'type' => 'issue',
        'stock_item_id' => $item->id,
        'from_warehouse_id' => $warehouse->id,
        'quantity' => 20,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonPath('error.code', ErrorCode::InsufficientStock->value);
    $response->assertJsonPath('error.details.available_quantity', 5);
});

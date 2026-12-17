<?php

declare(strict_types=1);

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\Warehouse;
use App\Repositories\Inventory\StockMovementRepository;

test('on-hand quantity always equals the sum of applicable movements', function (): void {
    $tenant = Tenant::factory()->create();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouseA = Warehouse::factory()->for($tenant)->create();
    $warehouseB = Warehouse::factory()->for($tenant)->create();

    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create([
        'type' => 'receipt', 'to_warehouse_id' => $warehouseA->id, 'quantity' => 100,
    ]);
    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create([
        'type' => 'transfer', 'from_warehouse_id' => $warehouseA->id, 'to_warehouse_id' => $warehouseB->id, 'quantity' => 30,
    ]);
    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create([
        'type' => 'issue', 'from_warehouse_id' => $warehouseB->id, 'quantity' => 10,
    ]);

    $movements = app(StockMovementRepository::class);

    expect($movements->onHandAt($item->id, $warehouseA->id))->toBe(70);
    expect($movements->onHandAt($item->id, $warehouseB->id))->toBe(20);
    expect($movements->onHandTotal($item->id))->toBe(90);
});

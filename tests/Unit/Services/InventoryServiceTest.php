<?php

declare(strict_types=1);

use App\DTOs\Inventory\RecordStockMovementData;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Inventory\StockItemRepository;
use App\Repositories\Inventory\StockMovementRepository;
use App\Services\Inventory\InventoryService;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    actAsTenantMember(Tenant::factory()->create(), User::factory()->create());
});

function issueOf(int $quantity): RecordStockMovementData
{
    return new RecordStockMovementData(StockMovementType::Issue, stockItemId: 1, quantity: $quantity, fromWarehouseId: 5, toWarehouseId: null, sourceReference: null);
}

test('an issue larger than the quantity at the source warehouse is rejected and nothing is recorded', function (): void {
    mock(StockItemRepository::class)->shouldReceive('findForUpdate')->with(1)->andReturn((new StockItem)->forceFill(['id' => 1]));
    $movements = mock(StockMovementRepository::class);
    $movements->shouldReceive('onHandAt')->with(1, 5)->andReturn(4);
    $movements->shouldNotReceive('create');

    expect(fn () => app(InventoryService::class)->recordMovement(issueOf(5)))
        ->toThrow(fn (InsufficientStockException $e) => expect($e->availableQuantity)->toBe(4));
});

test('a receipt never checks source stock', function (): void {
    mock(StockItemRepository::class)->shouldReceive('findForUpdate')->andReturn((new StockItem)->forceFill(['id' => 1]));
    $movements = mock(StockMovementRepository::class);
    $movements->shouldNotReceive('onHandAt');
    $movements->shouldReceive('create')->once()->andReturnUsing(fn (int $tenantId, int $userId, RecordStockMovementData $data) => (new StockMovement)->forceFill([
        'id' => 9, 'type' => $data->type, 'quantity' => $data->quantity, 'from_warehouse_id' => null, 'to_warehouse_id' => 5,
    ]));

    $result = app(InventoryService::class)->recordMovement(
        new RecordStockMovementData(StockMovementType::Receipt, 1, 3, null, 5, null),
    );

    expect($result->id)->toBe(9);
});

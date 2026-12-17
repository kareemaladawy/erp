<?php

declare(strict_types=1);

use App\DTOs\Procurement\RecordReceiptData;
use App\Exceptions\OverReceiptException;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Procurement\PurchaseOrderRepository;
use App\Services\Inventory\InventoryService;
use App\Services\Procurement\ProcurementService;

use function Pest\Laravel\mock;

test('receiving more than the remaining quantity is rejected before any stock is moved', function (): void {
    actAsTenantMember(Tenant::factory()->create(), User::factory()->create());

    $order = (new PurchaseOrder)->forceFill(['id' => 1]);
    $line = (new PurchaseOrderLine)->forceFill(['id' => 2, 'ordered_quantity' => 10, 'received_quantity' => 8]);

    mock(PurchaseOrderRepository::class, function ($mock) use ($order, $line): void {
        $mock->shouldReceive('findForUpdate')->with(1)->andReturn($order);
        $mock->shouldReceive('findLineForUpdate')->with(2)->andReturn($line);
        $mock->shouldNotReceive('addReceivedQuantity');
    });
    mock(InventoryService::class)->shouldNotReceive('recordMovement');

    expect(fn () => app(ProcurementService::class)->recordReceipt($order, $line, new RecordReceiptData(3)))
        ->toThrow(fn (OverReceiptException $e) => expect($e->remainingQuantity)->toBe(2));
});

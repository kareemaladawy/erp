<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Support\Pagination;
use Laravel\Sanctum\Sanctum;

test('stock items can be filtered and sorted through the allowlisted query language', function (): void {
    [$tenant, $admin] = createTenantWithUser();
    StockItem::factory()->for($tenant)->create(['code' => 'BOLT-2', 'is_active' => true]);
    StockItem::factory()->for($tenant)->create(['code' => 'BOLT-1', 'is_active' => true]);
    StockItem::factory()->for($tenant)->create(['code' => 'BOLT-3', 'is_active' => false]);
    StockItem::factory()->for($tenant)->create(['code' => 'NUT-1', 'is_active' => true]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/stock-items?filter[code][contains]=BOLT&filter[is_active]=true&sort=-code')
        ->assertOk()
        ->assertJsonPath('data.*.code', ['BOLT-2', 'BOLT-1'])
        ->assertJsonPath('meta.total', 2);
});

test('list responses include on-hand totals computed per item', function (): void {
    [$tenant, $admin] = createTenantWithUser();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();
    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create(['to_warehouse_id' => $warehouse->id, 'quantity' => 7]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/stock-items')->assertOk()->assertJsonPath('data.0.on_hand_total', 7);
});

test('filters, operators and sorts outside the allowlist are rejected', function (string $query): void {
    [, $admin] = createTenantWithUser();
    Sanctum::actingAs($admin);

    $this->getJson("/api/v1/stock-items?{$query}")
        ->assertUnprocessable()
        ->assertJsonPath('error.code', ErrorCode::ValidationFailed->value);
})->with([
    'unknown field' => 'filter[tenant_id]=1',
    'unsupported operator' => 'filter[is_active][contains]=1',
    'invalid value type' => 'filter[low_stock_threshold][gte]=abc',
    'unknown sort' => 'sort=password',
]);

test('page size is capped', function (): void {
    [, $admin] = createTenantWithUser();
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/stock-items?per_page='.(Pagination::MAX_PER_PAGE + 1))->assertUnprocessable();
    $this->getJson('/api/v1/stock-items?per_page='.Pagination::MAX_PER_PAGE)->assertOk()->assertJsonPath('meta.per_page', Pagination::MAX_PER_PAGE);
});

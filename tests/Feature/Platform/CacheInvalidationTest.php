<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\StockItem;
use App\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

test('a cached stock item reflects a new movement on the next read', function (): void {
    [$tenant, $admin] = createTenantWithUser();
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    $this->getJson("/api/v1/stock-items/{$item->id}")->assertJsonPath('on_hand_total', 0);
    $this->getJson('/api/v1/stock-items')->assertJsonPath('data.0.on_hand_total', 0);

    $this->postJson('/api/v1/stock-movements', [
        'type' => 'receipt', 'stock_item_id' => $item->id, 'to_warehouse_id' => $warehouse->id, 'quantity' => 12,
    ])->assertCreated();

    $this->getJson("/api/v1/stock-items/{$item->id}")->assertJsonPath('on_hand_total', 12);
    $this->getJson('/api/v1/stock-items')->assertJsonPath('data.0.on_hand_total', 12);
});

test('a cached account balance reflects a new payment on the next read', function (): void {
    [, $admin] = createTenantWithUser();
    Sanctum::actingAs($admin);

    $invoiceId = $this->postJson('/api/v1/invoices', [
        'direction' => 'receivable', 'counterparty_name' => 'Customer', 'total_amount_minor_units' => 1000,
    ])->json('id');

    $receivable = Account::where('name', 'Accounts Receivable')->firstOrFail();
    $this->getJson("/api/v1/accounts/{$receivable->id}")->assertJsonPath('balance_minor_units', 1000);

    $this->postJson("/api/v1/invoices/{$invoiceId}/payments", ['amount_minor_units' => 400])->assertCreated();

    $this->getJson("/api/v1/accounts/{$receivable->id}")->assertJsonPath('balance_minor_units', 600);
});

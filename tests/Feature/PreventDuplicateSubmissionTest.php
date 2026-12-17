<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Enums\MembershipRole;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Support\HttpHeader;
use Laravel\Sanctum\Sanctum;

/**
 * @return array{0: array<string, mixed>}
 */
function receiptPayload(): array
{
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    $item = StockItem::factory()->for($tenant)->create();
    $warehouse = Warehouse::factory()->for($tenant)->create();

    Sanctum::actingAs($admin);

    return [[
        'type' => 'receipt',
        'stock_item_id' => $item->id,
        'to_warehouse_id' => $warehouse->id,
        'quantity' => 10,
    ]];
}

test('submitting the same stock movement twice in rapid succession is processed once', function (): void {
    [$payload] = receiptPayload();

    $first = $this->postJson('/api/v1/stock-movements', $payload)->assertCreated();
    $second = $this->postJson('/api/v1/stock-movements', $payload)->assertCreated();

    $second->assertHeader(HttpHeader::IDEMPOTENT_REPLAYED, 'true');
    expect($second->json('id'))->toBe($first->json('id'));
    expect(StockMovement::count())->toBe(1);
});

test('a retry with the same idempotency key replays the original response even after the double-click window', function (): void {
    [$payload] = receiptPayload();
    $headers = [HttpHeader::IDEMPOTENCY_KEY => 'movement-123'];

    $first = $this->postJson('/api/v1/stock-movements', $payload, $headers)->assertCreated();

    $this->travel(1)->hours();

    $this->postJson('/api/v1/stock-movements', $payload, $headers)
        ->assertCreated()
        ->assertHeader(HttpHeader::IDEMPOTENT_REPLAYED, 'true')
        ->assertJsonPath('id', $first->json('id'));

    expect(StockMovement::count())->toBe(1);
});

test('reusing an idempotency key with a different body is rejected', function (): void {
    [$payload] = receiptPayload();
    $headers = [HttpHeader::IDEMPOTENCY_KEY => 'movement-456'];

    $this->postJson('/api/v1/stock-movements', $payload, $headers)->assertCreated();

    $this->postJson('/api/v1/stock-movements', [...$payload, 'quantity' => 99], $headers)
        ->assertUnprocessable()
        ->assertJsonPath('error.code', ErrorCode::IdempotencyKeyMismatch->value);

    expect(StockMovement::count())->toBe(1);
});

test('a failed request is not stored, so a corrected retry with the same key is processed', function (): void {
    [$payload] = receiptPayload();
    $headers = [HttpHeader::IDEMPOTENCY_KEY => 'movement-789'];

    $this->postJson('/api/v1/stock-movements', [...$payload, 'quantity' => 0], $headers)->assertUnprocessable();

    $this->postJson('/api/v1/stock-movements', [...$payload, 'quantity' => 0], $headers)
        ->assertUnprocessable()
        ->assertJsonPath('error.code', ErrorCode::ValidationFailed->value);
});

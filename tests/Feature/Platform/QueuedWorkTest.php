<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Enums\QueueName;
use App\Jobs\Inventory\CheckLowStock;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\LowStockNotification;
use App\Notifications\MembershipInvitationNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

test('issuing stock queues a low-stock check on the inventory queue', function (): void {
    [$tenant, $admin] = createTenantWithUser();
    $item = StockItem::factory()->for($tenant)->create(['low_stock_threshold' => 10]);
    $warehouse = Warehouse::factory()->for($tenant)->create();
    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create(['to_warehouse_id' => $warehouse->id, 'quantity' => 20]);

    Queue::fake([CheckLowStock::class]);
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/stock-movements', [
        'type' => 'issue', 'stock_item_id' => $item->id, 'from_warehouse_id' => $warehouse->id, 'quantity' => 15,
    ])->assertCreated();

    Queue::assertPushedOn(QueueName::Inventory->value, CheckLowStock::class, fn (CheckLowStock $job): bool => $job->stockItemId === $item->id && $job->tenantId === $tenant->id);
});

test('the low-stock check emails admins and inventory managers when the item is below threshold', function (): void {
    [$tenant, $admin] = createTenantWithUser();
    [, $viewer, $viewerMembership] = createTenantWithUser(MembershipRole::Viewer);
    $viewerMembership->update(['tenant_id' => $tenant->id]);
    $item = StockItem::factory()->for($tenant)->create(['low_stock_threshold' => 10]);
    $warehouse = Warehouse::factory()->for($tenant)->create();
    StockMovement::factory()->for($tenant)->for($item, 'stockItem')->create(['to_warehouse_id' => $warehouse->id, 'quantity' => 3]);

    Notification::fake();

    CheckLowStock::dispatchSync($tenant->id, $item->id);

    Notification::assertSentTo($admin, LowStockNotification::class, fn (LowStockNotification $n): bool => $n->item->onHandTotal === 3);
    Notification::assertNotSentTo($viewer, LowStockNotification::class);
});

test('inviting a member queues the invitation email on the mail queue', function (): void {
    [, $admin] = createTenantWithUser();
    Notification::fake();
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/memberships', ['email' => 'new@acme.com', 'name' => 'New', 'role' => 'viewer'])->assertCreated();

    Notification::assertSentTo(
        User::where('email', 'new@acme.com')->firstOrFail(),
        MembershipInvitationNotification::class,
        fn (MembershipInvitationNotification $notification): bool => $notification->queue === QueueName::Mail->value
            && $notification->role === MembershipRole::Viewer,
    );
});

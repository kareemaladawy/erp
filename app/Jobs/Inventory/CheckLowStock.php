<?php

declare(strict_types=1);

namespace App\Jobs\Inventory;

use App\Enums\MembershipRole;
use App\Enums\QueueName;
use App\Notifications\LowStockNotification;
use App\Services\Inventory\InventoryService;
use App\Services\Tenancy\TenancyService;
use App\Support\CurrentTenant;
use App\Support\Duration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * After stock leaves a warehouse, checks (off the request path) whether
 * the item fell below its low-stock threshold and emails the tenant's
 * admins and inventory managers. Unique per item for a short window, so a
 * burst of issues produces one check, not one per movement.
 */
class CheckLowStock implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public int $uniqueFor;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $stockItemId,
    ) {
        $this->onQueue(QueueName::Inventory->value);
        $this->uniqueFor = Duration::minutes(1);
    }

    public function uniqueId(): string
    {
        return "{$this->tenantId}:{$this->stockItemId}";
    }

    public function handle(CurrentTenant $currentTenant, TenancyService $tenancy, InventoryService $inventory): void
    {
        $tenant = $tenancy->findActiveTenant($this->tenantId);
        if ($tenant === null) {
            return;
        }

        $currentTenant->set($tenant);

        $item = $inventory->freshStockItem($this->stockItemId);
        if ($item === null || ! $item->isLowStock()) {
            return;
        }

        $recipients = $tenancy->activeMembersWithRoles($tenant->id, [MembershipRole::Admin, MembershipRole::InventoryManager]);

        Notification::send($recipients, new LowStockNotification($item));

        Log::warning('inventory.low_stock.detected', [
            'tenant_id' => $tenant->id,
            'stock_item_id' => $item->id,
            'on_hand_total' => $item->onHandTotal,
            'threshold' => $item->lowStockThreshold,
            'recipients' => count($recipients),
        ]);
    }
}

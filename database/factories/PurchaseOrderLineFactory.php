<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\StockItem;
use App\Models\Tenant;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrderLine>
 */
class PurchaseOrderLineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'purchase_order_id' => PurchaseOrder::factory(),
            'stock_item_id' => StockItem::factory(),
            'ordered_quantity' => fake()->numberBetween(1, 100),
            'received_quantity' => 0,
            'destination_warehouse_id' => Warehouse::factory(),
            'unit_price_minor_units' => fake()->numberBetween(100, 10000),
        ];
    }
}

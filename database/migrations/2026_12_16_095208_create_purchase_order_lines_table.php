<?php

declare(strict_types=1);

use App\Support\Database\ForeignKeys;
use App\Support\Database\SchemaName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            ForeignKeys::add($table, 'purchase_order_id', 'purchase_orders')->cascadeOnDelete();
            ForeignKeys::add($table, 'stock_item_id', 'stock_items');
            $table->unsignedInteger('ordered_quantity');
            $table->unsignedInteger('received_quantity');
            ForeignKeys::add($table, 'destination_warehouse_id', 'warehouses');
            $table->bigInteger('unit_price_minor_units');
            ForeignKeys::addAuditColumns($table, createdBy: false);
            $table->timestamps();

            // Lines are always read per order (show, status recalculation).
            $table->index('purchase_order_id', SchemaName::index('purchase_order_lines', 'purchase_order_id'));
            $table->index('stock_item_id', SchemaName::index('purchase_order_lines', 'stock_item_id'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_lines');
    }
};

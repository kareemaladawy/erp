<?php

declare(strict_types=1);

use App\Enums\StockMovementType;
use App\Support\Database\ForeignKeys;
use App\Support\Database\SchemaName;
use App\Support\FieldLength;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            ForeignKeys::add($table, 'stock_item_id', 'stock_items')->cascadeOnDelete();
            $table->enum('type', StockMovementType::values());
            $table->unsignedInteger('quantity');
            ForeignKeys::add($table, 'from_warehouse_id', 'warehouses', nullable: true)->nullOnDelete();
            ForeignKeys::add($table, 'to_warehouse_id', 'warehouses', nullable: true)->nullOnDelete();
            $table->string('source_reference', FieldLength::SOURCE_REFERENCE)->nullable();
            ForeignKeys::add($table, 'performed_by_user_id', 'users');
            $table->timestamp('created_at');

            // On-hand aggregation per item and source / destination warehouse.
            $table->index(['stock_item_id', 'from_warehouse_id'], SchemaName::index('stock_movements', ['stock_item_id', 'from_warehouse_id']));
            $table->index(['stock_item_id', 'to_warehouse_id'], SchemaName::index('stock_movements', ['stock_item_id', 'to_warehouse_id']));
            $table->index('tenant_id', SchemaName::index('stock_movements', 'tenant_id'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};

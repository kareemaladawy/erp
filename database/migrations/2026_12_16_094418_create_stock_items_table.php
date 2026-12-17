<?php

declare(strict_types=1);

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
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            $table->string('code', FieldLength::STOCK_ITEM_CODE);
            $table->string('description', FieldLength::STOCK_ITEM_DESCRIPTION);
            $table->string('unit_of_measure', FieldLength::UNIT_OF_MEASURE);
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->boolean('is_active');
            ForeignKeys::addAuditColumns($table);
            $table->timestamps();

            // Code is unique per tenant; also serves code lookups/filters.
            $table->unique(['tenant_id', 'code'], SchemaName::unique('stock_items', ['tenant_id', 'code']));
            // List endpoint filter (is_active) and PO validation (active items).
            $table->index(['tenant_id', 'is_active'], SchemaName::index('stock_items', ['tenant_id', 'is_active']));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_items');
    }
};

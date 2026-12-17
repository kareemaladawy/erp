<?php

declare(strict_types=1);

use App\Enums\PurchaseOrderStatus;
use App\Support\Database\ForeignKeys;
use App\Support\Database\SchemaName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            ForeignKeys::add($table, 'supplier_id', 'suppliers');
            $table->enum('status', PurchaseOrderStatus::values());
            $table->bigInteger('total_amount_minor_units');
            ForeignKeys::add($table, 'created_by_user_id', 'users');
            ForeignKeys::addAuditColumns($table, createdBy: false);
            $table->timestamps();

            $table->index(['tenant_id', 'status'], SchemaName::index('purchase_orders', ['tenant_id', 'status']));
            $table->index('supplier_id', SchemaName::index('purchase_orders', 'supplier_id'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};

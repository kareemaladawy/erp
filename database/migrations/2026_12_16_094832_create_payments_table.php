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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            ForeignKeys::add($table, 'invoice_id', 'invoices')->cascadeOnDelete();
            $table->bigInteger('amount_minor_units');
            ForeignKeys::add($table, 'recorded_by_user_id', 'users');
            $table->timestamp('created_at');

            $table->index('invoice_id', SchemaName::index('payments', 'invoice_id'));
            $table->index('tenant_id', SchemaName::index('payments', 'tenant_id'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

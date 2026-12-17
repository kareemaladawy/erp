<?php

declare(strict_types=1);

use App\Enums\InvoiceDirection;
use App\Enums\InvoiceStatus;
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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            $table->enum('direction', InvoiceDirection::values());
            $table->string('counterparty_name', FieldLength::COUNTERPARTY_NAME);
            $table->bigInteger('total_amount_minor_units');
            $table->bigInteger('outstanding_amount_minor_units');
            $table->enum('status', InvoiceStatus::values());
            ForeignKeys::addAuditColumns($table);
            $table->timestamps();

            $table->index(['tenant_id', 'status'], SchemaName::index('invoices', ['tenant_id', 'status']));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};

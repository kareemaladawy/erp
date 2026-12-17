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
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            ForeignKeys::add($table, 'account_id', 'accounts')->cascadeOnDelete();
            $table->bigInteger('amount_minor_units');
            $table->string('reference_type', FieldLength::MORPH_TYPE);
            $table->unsignedBigInteger('reference_id');
            $table->timestamp('created_at');

            // Balance = SUM(amount) per account; covering index.
            $table->index(['account_id', 'amount_minor_units'], SchemaName::index('ledger_entries', ['account_id', 'amount_minor_units']));
            $table->index(['reference_type', 'reference_id'], SchemaName::index('ledger_entries', ['reference_type', 'reference_id']));
            $table->index('tenant_id', SchemaName::index('ledger_entries', 'tenant_id'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};

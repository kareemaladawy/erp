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
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            $table->string('name', FieldLength::WAREHOUSE_NAME);
            $table->boolean('is_active');
            ForeignKeys::addAuditColumns($table, updatedBy: false);
            $table->timestamps();

            $table->index('tenant_id', SchemaName::index('warehouses', 'tenant_id'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};

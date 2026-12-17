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
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            $table->string('name', FieldLength::SUPPLIER_NAME);
            $table->boolean('is_active');
            ForeignKeys::addAuditColumns($table);
            $table->timestamps();

            $table->index('tenant_id', SchemaName::index('suppliers', 'tenant_id'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};

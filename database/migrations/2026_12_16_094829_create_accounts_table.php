<?php

declare(strict_types=1);

use App\Enums\AccountType;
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
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            $table->string('name', FieldLength::ACCOUNT_NAME);
            $table->enum('type', AccountType::values());
            $table->boolean('is_active');
            ForeignKeys::addAuditColumns($table);
            $table->timestamps();

            // System-account lookup by name; also prevents duplicate names.
            $table->unique(['tenant_id', 'name'], SchemaName::unique('accounts', ['tenant_id', 'name']));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};

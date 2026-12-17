<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Support\Database\ForeignKeys;
use App\Support\Database\SchemaName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_memberships', function (Blueprint $table) {
            $table->id();
            ForeignKeys::add($table, 'tenant_id', 'tenants')->cascadeOnDelete();
            ForeignKeys::add($table, 'user_id', 'users')->cascadeOnDelete();
            $table->enum('role', MembershipRole::values());
            $table->boolean('is_active');
            ForeignKeys::addAuditColumns($table);
            $table->timestamps();

            // Membership listing per tenant + one membership per user per tenant.
            $table->unique(['tenant_id', 'user_id'], SchemaName::unique('tenant_memberships', ['tenant_id', 'user_id']));
            // ResolveTenant runs on every request: active memberships of a user.
            $table->index(['user_id', 'is_active'], SchemaName::index('tenant_memberships', ['user_id', 'is_active']));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_memberships');
    }
};

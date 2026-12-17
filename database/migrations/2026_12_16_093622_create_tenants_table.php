<?php

declare(strict_types=1);

use App\Enums\TenantStatus;
use App\Support\FieldLength;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name', FieldLength::COMPANY_NAME);
            $table->enum('status', TenantStatus::values());
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};

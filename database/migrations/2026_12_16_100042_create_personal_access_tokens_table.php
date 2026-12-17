<?php

declare(strict_types=1);

use App\Support\Database\SchemaName;
use App\Support\FieldLength;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable', SchemaName::index('personal_access_tokens', ['tokenable_type', 'tokenable_id']));
            $table->string('name', FieldLength::TOKEN_NAME);
            $table->string('token', FieldLength::TOKEN_HASH);
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique('token', SchemaName::unique('personal_access_tokens', 'token'));
            $table->index('expires_at', SchemaName::index('personal_access_tokens', 'expires_at'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};

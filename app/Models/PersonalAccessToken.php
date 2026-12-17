<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SelectsExplicitColumns;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Sanctum's token model, extended only so token lookups on every
 * authenticated request select explicit columns instead of `*`.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use SelectsExplicitColumns;

    public const array COLUMNS = [
        'id', 'tokenable_type', 'tokenable_id', 'name', 'token', 'abilities',
        'last_used_at', 'expires_at', 'created_at', 'updated_at',
    ];
}

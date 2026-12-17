<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Named rate limiters registered in AppServiceProvider.
 */
enum RateLimiterName: string
{
    use HasValues;

    case Api = 'api';
    case Login = 'login';
    case Registration = 'registration';
    case SensitiveWrite = 'sensitive-write';
}

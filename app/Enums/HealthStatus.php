<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Result of a single dependency health check, and of the report overall.
 */
enum HealthStatus: string
{
    use HasValues;

    case Up = 'up';
    case Down = 'down';
}

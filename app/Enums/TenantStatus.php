<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * data-model.md § Tenant.status.
 */
enum TenantStatus: string
{
    use HasValues;

    case Active = 'active';
    case Suspended = 'suspended';
}

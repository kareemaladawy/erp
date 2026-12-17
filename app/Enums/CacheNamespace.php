<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Tenant-scoped cache namespaces; each is invalidated as a whole by bumping its version.
 */
enum CacheNamespace: string
{
    use HasValues;

    case StockItems = 'stock-items';
    case Accounts = 'accounts';
}

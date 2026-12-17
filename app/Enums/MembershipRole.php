<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * data-model.md § TenantMembership.role.
 */
enum MembershipRole: string
{
    use HasValues;

    case Admin = 'admin';
    case Accountant = 'accountant';
    case InventoryManager = 'inventory_manager';
    case ProcurementManager = 'procurement_manager';
    case Viewer = 'viewer';
}

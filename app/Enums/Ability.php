<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Policy ability names, used by route-level authorization middleware.
 */
enum Ability: string
{
    use HasValues;

    case ViewAny = 'viewAny';
    case View = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Invite = 'invite';
}

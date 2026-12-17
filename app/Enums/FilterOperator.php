<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Operators accepted by the list-endpoint query language: ?filter[field][operator]=value.
 */
enum FilterOperator: string
{
    use HasValues;

    case Eq = 'eq';
    case Neq = 'neq';
    case Gt = 'gt';
    case Gte = 'gte';
    case Lt = 'lt';
    case Lte = 'lte';
    case In = 'in';
    case Contains = 'contains';
}

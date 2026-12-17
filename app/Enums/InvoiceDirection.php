<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * data-model.md § Invoice.direction.
 */
enum InvoiceDirection: string
{
    use HasValues;

    case Receivable = 'receivable';
    case Payable = 'payable';
}

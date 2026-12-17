<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * data-model.md § Invoice.status: derived from the outstanding amount,
 * never independently set.
 */
enum InvoiceStatus: string
{
    use HasValues;

    case Outstanding = 'outstanding';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';

    public static function fromAmounts(int $outstandingMinorUnits, int $totalMinorUnits): self
    {
        return match (true) {
            $outstandingMinorUnits <= 0 => self::Paid,
            $outstandingMinorUnits < $totalMinorUnits => self::PartiallyPaid,
            default => self::Outstanding,
        };
    }
}

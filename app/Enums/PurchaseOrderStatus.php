<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * data-model.md § PurchaseOrder state transitions: derived from line-level
 * receipt state, never independently settable (FR-025).
 */
enum PurchaseOrderStatus: string
{
    use HasValues;

    case Open = 'open';
    case PartiallyReceived = 'partially_received';
    case Closed = 'closed';

    public static function fromLineCounts(int $totalLines, int $fullyReceivedLines, int $startedLines): self
    {
        return match (true) {
            $totalLines > 0 && $fullyReceivedLines === $totalLines => self::Closed,
            $startedLines > 0 => self::PartiallyReceived,
            default => self::Open,
        };
    }
}

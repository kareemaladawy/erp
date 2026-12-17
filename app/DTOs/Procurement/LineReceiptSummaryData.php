<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

/**
 * Aggregate receipt state of a purchase order's lines, computed in SQL.
 */
final readonly class LineReceiptSummaryData
{
    public function __construct(
        public int $totalLines,
        public int $fullyReceivedLines,
        public int $startedLines,
    ) {}
}

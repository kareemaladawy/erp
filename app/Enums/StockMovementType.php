<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * data-model.md § StockMovement.type and its warehouse nullability rules:
 * receipt needs a destination, issue needs a source, transfer needs both.
 */
enum StockMovementType: string
{
    use HasValues;

    case Receipt = 'receipt';
    case Issue = 'issue';
    case Transfer = 'transfer';

    public function requiresSourceWarehouse(): bool
    {
        return $this !== self::Receipt;
    }

    public function requiresDestinationWarehouse(): bool
    {
        return $this !== self::Issue;
    }

    /**
     * @return list<string>
     */
    public static function valuesRequiringSource(): array
    {
        return array_values(array_map(
            static fn (self $type): string => $type->value,
            array_filter(self::cases(), static fn (self $type): bool => $type->requiresSourceWarehouse()),
        ));
    }

    /**
     * @return list<string>
     */
    public static function valuesRequiringDestination(): array
    {
        return array_values(array_map(
            static fn (self $type): string => $type->value,
            array_filter(self::cases(), static fn (self $type): bool => $type->requiresDestinationWarehouse()),
        ));
    }
}

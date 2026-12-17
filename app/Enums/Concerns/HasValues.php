<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

/**
 * Shared helper for string-backed enums whose values are persisted or
 * validated (migrations, Rule::in, casts).
 */
trait HasValues
{
    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

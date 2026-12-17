<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Scopes\ExplicitColumnsScope;

/**
 * Applied to every model: queries select the columns listed in the
 * model's COLUMNS constant instead of `*`.
 */
trait SelectsExplicitColumns
{
    public static function bootSelectsExplicitColumns(): void
    {
        static::addGlobalScope(new ExplicitColumnsScope);
    }

    /**
     * @return list<string>
     */
    public function selectableColumns(): array
    {
        return static::COLUMNS;
    }
}

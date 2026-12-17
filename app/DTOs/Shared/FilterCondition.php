<?php

declare(strict_types=1);

namespace App\DTOs\Shared;

use App\Enums\FilterOperator;

final readonly class FilterCondition
{
    /**
     * @param  string|int|bool|list<string|int|bool>  $value
     */
    public function __construct(
        public string $column,
        public FilterOperator $operator,
        public string|int|bool|array $value,
    ) {}
}

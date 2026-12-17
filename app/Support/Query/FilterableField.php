<?php

declare(strict_types=1);

namespace App\Support\Query;

use App\Enums\FieldType;
use App\Enums\FilterOperator;

/**
 * One allowlisted filter: the public field name maps to a real column and
 * only the listed operators are accepted for it.
 */
final readonly class FilterableField
{
    /**
     * @param  list<FilterOperator>  $operators
     */
    public function __construct(
        public string $column,
        public FieldType $type,
        public array $operators = [FilterOperator::Eq],
    ) {}

    public function allows(FilterOperator $operator): bool
    {
        return in_array($operator, $this->operators, true);
    }
}

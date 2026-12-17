<?php

declare(strict_types=1);

namespace App\Support\Query;

/**
 * Per-endpoint allowlist for the list query language. Anything not listed
 * here is rejected with a validation error rather than silently ignored.
 */
final readonly class ListQueryDefinition
{
    /**
     * @param  array<string, FilterableField>  $filterable  public field name => field
     * @param  array<string, string>  $sortable  public field name => column
     * @param  string  $defaultSort  e.g. "-created_at"
     */
    public function __construct(
        public array $filterable,
        public array $sortable,
        public string $defaultSort,
    ) {}
}

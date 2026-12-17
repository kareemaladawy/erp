<?php

declare(strict_types=1);

namespace App\DTOs\Shared;

/**
 * A validated, allowlisted list request: filters, sorting and pagination.
 */
final readonly class ListQuery
{
    /**
     * @param  list<FilterCondition>  $filters
     * @param  list<SortField>  $sorts
     */
    public function __construct(
        public array $filters,
        public array $sorts,
        public int $page,
        public int $perPage,
    ) {}

    /**
     * Stable fingerprint, used as part of cache keys for list results.
     */
    public function fingerprint(): string
    {
        return hash('xxh128', serialize($this));
    }
}

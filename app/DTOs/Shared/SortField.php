<?php

declare(strict_types=1);

namespace App\DTOs\Shared;

final readonly class SortField
{
    public const string DESCENDING_PREFIX = '-';

    public function __construct(
        public string $column,
        public bool $descending,
    ) {}

    public function direction(): string
    {
        return $this->descending ? 'desc' : 'asc';
    }
}

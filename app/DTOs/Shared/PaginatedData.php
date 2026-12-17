<?php

declare(strict_types=1);

namespace App\DTOs\Shared;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use JsonSerializable;

/**
 * Standard list response envelope (contracts/README.md § Pagination).
 *
 * @template TItem of JsonSerializable
 */
final readonly class PaginatedData implements JsonSerializable
{
    /**
     * @param  list<TItem>  $data
     */
    public function __construct(
        public array $data,
        public int $currentPage,
        public int $perPage,
        public int $lastPage,
        public int $total,
    ) {}

    /**
     * @template TModel
     * @template TMapped of JsonSerializable
     *
     * @param  LengthAwarePaginator<int, TModel>  $paginator
     * @param  callable(TModel): TMapped  $map
     * @return self<TMapped>
     */
    public static function fromPaginator(LengthAwarePaginator $paginator, callable $map): self
    {
        return new self(
            data: array_values(array_map($map, $paginator->items())),
            currentPage: $paginator->currentPage(),
            perPage: $paginator->perPage(),
            lastPage: $paginator->lastPage(),
            total: $paginator->total(),
        );
    }

    /**
     * @return array{data: list<TItem>, meta: array{current_page: int, per_page: int, last_page: int, total: int}}
     */
    public function jsonSerialize(): array
    {
        return [
            'data' => $this->data,
            'meta' => [
                'current_page' => $this->currentPage,
                'per_page' => $this->perPage,
                'last_page' => $this->lastPage,
                'total' => $this->total,
            ],
        ];
    }
}

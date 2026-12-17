<?php

declare(strict_types=1);

namespace App\Support\Query;

use App\DTOs\Shared\FilterCondition;
use App\DTOs\Shared\ListQuery;
use App\Enums\FilterOperator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Applies a validated ListQuery (filters, sorts, pagination) to an
 * Eloquent query. Shared by every repository that backs a list endpoint.
 */
class ListQueryApplier
{
    private const string TIEBREAKER_DIRECTION = 'desc';

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(Builder $query, ListQuery $listQuery): LengthAwarePaginator
    {
        foreach ($listQuery->filters as $filter) {
            $this->applyFilter($query, $filter);
        }

        foreach ($listQuery->sorts as $sort) {
            $query->orderBy($query->qualifyColumn($sort->column), $sort->direction());
        }

        // Deterministic ordering so rows never repeat/skip across pages.
        $query->orderBy($query->getModel()->getQualifiedKeyName(), self::TIEBREAKER_DIRECTION);

        return $query->paginate(perPage: $listQuery->perPage, page: $listQuery->page);
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    private function applyFilter(Builder $query, FilterCondition $filter): void
    {
        $column = $query->qualifyColumn($filter->column);

        match ($filter->operator) {
            FilterOperator::Eq => $query->where($column, '=', $filter->value),
            FilterOperator::Neq => $query->where($column, '!=', $filter->value),
            FilterOperator::Gt => $query->where($column, '>', $filter->value),
            FilterOperator::Gte => $query->where($column, '>=', $filter->value),
            FilterOperator::Lt => $query->where($column, '<', $filter->value),
            FilterOperator::Lte => $query->where($column, '<=', $filter->value),
            FilterOperator::In => $query->whereIn($column, (array) $filter->value),
            FilterOperator::Contains => $query->whereLike($column, '%'.addcslashes((string) $filter->value, '%_\\').'%'),
        };
    }
}

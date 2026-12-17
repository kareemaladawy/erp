<?php

declare(strict_types=1);

namespace App\Http\Requests\Shared;

use App\DTOs\Shared\FilterCondition;
use App\DTOs\Shared\ListQuery;
use App\DTOs\Shared\SortField;
use App\Enums\FilterOperator;
use App\Support\Pagination;
use App\Support\Query\FilterableField;
use App\Support\Query\ListQueryDefinition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Base request for list endpoints. Query language:
 *
 *   ?filter[is_active]=true                 (implicit "eq")
 *   ?filter[code][contains]=BOLT
 *   ?filter[role][in]=admin,viewer
 *   ?sort=-created_at,code                  ("-" = descending)
 *   ?page=2&per_page=50                     (per_page capped at Pagination::MAX_PER_PAGE)
 *
 * Only fields/operators/sorts allowlisted by definition() are accepted;
 * anything else fails validation instead of being silently ignored.
 */
abstract class ListRequest extends FormRequest
{
    private const string FILTER = 'filter';

    private const string SORT = 'sort';

    private const string PAGE = 'page';

    private const string PER_PAGE = 'per_page';

    private const string LIST_SEPARATOR = ',';

    abstract public function definition(): ListQueryDefinition;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::FILTER => ['sometimes', 'array'],
            self::SORT => ['sometimes', 'string'],
            self::PAGE => ['sometimes', 'integer', 'min:'.Pagination::FIRST_PAGE],
            self::PER_PAGE => ['sometimes', 'integer', 'min:1', 'max:'.Pagination::MAX_PER_PAGE],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $definition = $this->definition();

                foreach ($this->rawFilters() as $field => [$operatorValue, $rawValue]) {
                    $filterable = $definition->filterable[$field] ?? null;
                    $operator = FilterOperator::tryFrom($operatorValue);

                    if ($filterable === null) {
                        $validator->errors()->add(self::FILTER.'.'.$field, "Filtering by [{$field}] is not supported.");

                        continue;
                    }

                    if ($operator === null || ! $filterable->allows($operator)) {
                        $validator->errors()->add(self::FILTER.'.'.$field, "Operator [{$operatorValue}] is not supported for [{$field}].");

                        continue;
                    }

                    foreach ($this->splitValues($operator, $rawValue) as $value) {
                        if (! $filterable->type->isValid($value)) {
                            $validator->errors()->add(self::FILTER.'.'.$field, "Invalid value for [{$field}].");
                        }
                    }
                }

                foreach ($this->rawSorts() as $sortField) {
                    if (! array_key_exists(ltrim($sortField, SortField::DESCENDING_PREFIX), $definition->sortable)) {
                        $validator->errors()->add(self::SORT, "Sorting by [{$sortField}] is not supported.");
                    }
                }
            },
        ];
    }

    public function toListQuery(): ListQuery
    {
        $definition = $this->definition();

        $filters = [];
        foreach ($this->rawFilters() as $field => [$operatorValue, $rawValue]) {
            $filterable = $definition->filterable[$field];
            $operator = FilterOperator::from($operatorValue);
            $filters[] = new FilterCondition(
                column: $filterable->column,
                operator: $operator,
                value: $this->castValue($filterable, $operator, $rawValue),
            );
        }

        $rawSorts = $this->rawSorts();
        $sorts = array_map(
            static fn (string $sortField): SortField => new SortField(
                column: $definition->sortable[ltrim($sortField, SortField::DESCENDING_PREFIX)],
                descending: str_starts_with($sortField, SortField::DESCENDING_PREFIX),
            ),
            $rawSorts === [] ? [$definition->defaultSort] : $rawSorts,
        );

        return new ListQuery(
            filters: $filters,
            sorts: $sorts,
            page: $this->integer(self::PAGE, Pagination::FIRST_PAGE),
            perPage: $this->integer(self::PER_PAGE, Pagination::DEFAULT_PER_PAGE),
        );
    }

    /**
     * @return array<string, array{0: string, 1: string}> field => [operator, raw value]
     */
    private function rawFilters(): array
    {
        $filters = [];
        $input = $this->query(self::FILTER, []);

        foreach (is_array($input) ? $input : [] as $field => $value) {
            if (is_array($value)) {
                foreach ($value as $operator => $operand) {
                    $filters[(string) $field] = [(string) $operator, (string) (is_scalar($operand) ? $operand : '')];
                }

                continue;
            }

            $filters[(string) $field] = [FilterOperator::Eq->value, (string) $value];
        }

        return $filters;
    }

    /**
     * @return list<string>
     */
    private function rawSorts(): array
    {
        $sort = $this->query(self::SORT);

        return is_string($sort) && $sort !== '' ? array_values(array_filter(explode(self::LIST_SEPARATOR, $sort))) : [];
    }

    /**
     * @return list<string>
     */
    private function splitValues(FilterOperator $operator, string $rawValue): array
    {
        return $operator === FilterOperator::In ? explode(self::LIST_SEPARATOR, $rawValue) : [$rawValue];
    }

    /**
     * @return string|int|bool|list<string|int|bool>
     */
    private function castValue(FilterableField $filterable, FilterOperator $operator, string $rawValue): string|int|bool|array
    {
        $values = array_map($filterable->type->cast(...), $this->splitValues($operator, $rawValue));

        return $operator === FilterOperator::In ? $values : $values[0];
    }
}

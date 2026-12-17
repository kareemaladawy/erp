<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use App\Enums\FieldType;
use App\Enums\FilterOperator;
use App\Http\Requests\Shared\ListRequest;
use App\Support\Query\FilterableField;
use App\Support\Query\ListQueryDefinition;

class ListStockItemsRequest extends ListRequest
{
    public function definition(): ListQueryDefinition
    {
        return new ListQueryDefinition(
            filterable: [
                'code' => new FilterableField('code', FieldType::String, [FilterOperator::Eq, FilterOperator::Contains, FilterOperator::In]),
                'description' => new FilterableField('description', FieldType::String, [FilterOperator::Contains]),
                'unit_of_measure' => new FilterableField('unit_of_measure', FieldType::String),
                'is_active' => new FilterableField('is_active', FieldType::Boolean),
                'low_stock_threshold' => new FilterableField('low_stock_threshold', FieldType::Integer, [
                    FilterOperator::Eq, FilterOperator::Gt, FilterOperator::Gte, FilterOperator::Lt, FilterOperator::Lte,
                ]),
                'created_at' => new FilterableField('created_at', FieldType::DateTime, [FilterOperator::Gte, FilterOperator::Lte]),
            ],
            sortable: [
                'code' => 'code',
                'created_at' => 'created_at',
            ],
            defaultSort: 'code',
        );
    }
}

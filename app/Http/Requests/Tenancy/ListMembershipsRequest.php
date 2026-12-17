<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenancy;

use App\Enums\FieldType;
use App\Enums\FilterOperator;
use App\Http\Requests\Shared\ListRequest;
use App\Support\Query\FilterableField;
use App\Support\Query\ListQueryDefinition;

class ListMembershipsRequest extends ListRequest
{
    public function definition(): ListQueryDefinition
    {
        return new ListQueryDefinition(
            filterable: [
                'role' => new FilterableField('role', FieldType::String, [FilterOperator::Eq, FilterOperator::In]),
                'is_active' => new FilterableField('is_active', FieldType::Boolean),
            ],
            sortable: [
                'created_at' => 'created_at',
                'role' => 'role',
            ],
            defaultSort: '-created_at',
        );
    }
}

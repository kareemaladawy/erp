<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Replaces the implicit `SELECT *` on every Eloquent query (including
 * route-model binding, relations and eager loads) with the model's
 * explicit column list. Queries that already select columns or
 * aggregates are left untouched.
 */
class ExplicitColumnsScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if ($builder->getQuery()->columns === null && method_exists($model, 'selectableColumns')) {
            $builder->select($model->qualifyColumns($model->selectableColumns()));
        }
    }
}

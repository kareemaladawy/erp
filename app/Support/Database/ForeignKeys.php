<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ForeignKeyDefinition;

/**
 * Migration helper: adds an unsigned big-integer FK column and its named
 * constraint (fk_{table}_{column}) in one call.
 */
final class ForeignKeys
{
    public static function add(Blueprint $table, string $column, string $referencedTable, bool $nullable = false): ForeignKeyDefinition
    {
        $definition = $table->unsignedBigInteger($column);

        if ($nullable) {
            $definition->nullable();
        }

        return $table->foreign($column, SchemaName::foreign($table->getTable(), $column))
            ->references('id')
            ->on($referencedTable);
    }

    /**
     * Audit columns (FR-006): who created / last updated the row.
     */
    public static function addAuditColumns(Blueprint $table, bool $createdBy = true, bool $updatedBy = true): void
    {
        if ($createdBy) {
            self::add($table, 'performed_by_user_id', 'users', nullable: true)->nullOnDelete();
        }

        if ($updatedBy) {
            self::add($table, 'updated_by_user_id', 'users', nullable: true)->nullOnDelete();
        }
    }
}

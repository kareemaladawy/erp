<?php

declare(strict_types=1);

namespace App\Support\Database;

/**
 * Naming convention for indexes and constraints:
 *   idx_{table}_{columns}   regular / composite index
 *   uq_{table}_{columns}    unique index
 *   fk_{table}_{column}     foreign key
 */
final class SchemaName
{
    private const string SEPARATOR = '_';

    /**
     * @param  string|list<string>  $columns
     */
    public static function index(string $table, string|array $columns): string
    {
        return self::build('idx', $table, (array) $columns);
    }

    /**
     * @param  string|list<string>  $columns
     */
    public static function unique(string $table, string|array $columns): string
    {
        return self::build('uq', $table, (array) $columns);
    }

    public static function foreign(string $table, string $column): string
    {
        return self::build('fk', $table, [$column]);
    }

    /**
     * @param  list<string>  $columns
     */
    private static function build(string $prefix, string $table, array $columns): string
    {
        return implode(self::SEPARATOR, [$prefix, $table, ...$columns]);
    }
}

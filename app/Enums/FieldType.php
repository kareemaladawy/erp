<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Value types a list-endpoint filter can hold; used to cast the raw query
 * string value before it reaches the database.
 */
enum FieldType
{
    case String;
    case Integer;
    case Boolean;
    case DateTime;

    public function cast(string $raw): string|int|bool
    {
        return match ($this) {
            self::String, self::DateTime => $raw,
            self::Integer => (int) $raw,
            self::Boolean => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
        };
    }

    public function isValid(string $raw): bool
    {
        return match ($this) {
            self::String => true,
            self::Integer => filter_var($raw, FILTER_VALIDATE_INT) !== false,
            self::Boolean => filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== null,
            self::DateTime => strtotime($raw) !== false,
        };
    }
}

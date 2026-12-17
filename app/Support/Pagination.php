<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Limits applied to every paginated list endpoint.
 */
final class Pagination
{
    public const int DEFAULT_PER_PAGE = 25;

    public const int MAX_PER_PAGE = 100;

    public const int FIRST_PAGE = 1;
}

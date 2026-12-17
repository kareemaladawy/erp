<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * Base for expected, client-facing (4xx) failures. Rendered by
 * ApiExceptionRenderer as the uniform error envelope; not reported as an
 * error because it is a normal business outcome (the request log line
 * still records it, with its error code, at warning level).
 */
abstract class ApiException extends RuntimeException implements ShouldntReport
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        public readonly array $details = [],
        ?string $message = null,
    ) {
        parent::__construct($message ?? $errorCode->defaultMessage());
    }
}

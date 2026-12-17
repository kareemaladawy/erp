<?php

declare(strict_types=1);

namespace App\DTOs\Shared;

use App\Enums\ErrorCode;
use JsonSerializable;

/**
 * Uniform error envelope returned by every endpoint:
 *
 *   { "error": { "code": "INSUFFICIENT_STOCK", "message": "...", "details": {...} },
 *     "correlation_id": "..." }
 *
 * `code` is the stable reference clients use for localization.
 */
final readonly class ErrorData implements JsonSerializable
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public ErrorCode $code,
        public string $message,
        public array $details,
        public ?string $correlationId,
    ) {}

    /**
     * @return array{error: array{code: string, message: string, details: array<string, mixed>|object}, correlation_id: string|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'error' => [
                'code' => $this->code->value,
                'message' => $this->message,
                'details' => $this->details === [] ? (object) [] : $this->details,
            ],
            'correlation_id' => $this->correlationId,
        ];
    }
}

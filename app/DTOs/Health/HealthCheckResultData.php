<?php

declare(strict_types=1);

namespace App\DTOs\Health;

use App\Enums\HealthStatus;
use JsonSerializable;

final readonly class HealthCheckResultData implements JsonSerializable
{
    public function __construct(
        public string $name,
        public HealthStatus $status,
        public float $latencyMilliseconds,
    ) {}

    /**
     * @return array{status: string, latency_ms: float}
     */
    public function jsonSerialize(): array
    {
        return ['status' => $this->status->value, 'latency_ms' => $this->latencyMilliseconds];
    }
}

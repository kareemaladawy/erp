<?php

declare(strict_types=1);

namespace App\DTOs\Health;

use App\Enums\HealthStatus;
use JsonSerializable;

final readonly class HealthReportData implements JsonSerializable
{
    /**
     * @param  list<HealthCheckResultData>  $checks
     */
    public function __construct(
        public array $checks,
    ) {}

    public function status(): HealthStatus
    {
        foreach ($this->checks as $check) {
            if ($check->status === HealthStatus::Down) {
                return HealthStatus::Down;
            }
        }

        return HealthStatus::Up;
    }

    /**
     * @return array{status: string, checks: array<string, HealthCheckResultData>}
     */
    public function jsonSerialize(): array
    {
        $checks = [];
        foreach ($this->checks as $check) {
            $checks[$check->name] = $check;
        }

        return ['status' => $this->status()->value, 'checks' => $checks];
    }
}

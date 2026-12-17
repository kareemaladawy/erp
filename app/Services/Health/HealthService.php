<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\DTOs\Health\HealthCheckResultData;
use App\DTOs\Health\HealthReportData;
use App\Enums\HealthStatus;
use App\Support\Duration;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthService
{
    /**
     * @param  iterable<HealthCheck>  $checks
     */
    public function __construct(private readonly iterable $checks) {}

    public function report(): HealthReportData
    {
        $results = [];

        foreach ($this->checks as $check) {
            $start = hrtime(true);

            try {
                $check->ping();
                $status = HealthStatus::Up;
            } catch (Throwable $exception) {
                $status = HealthStatus::Down;
                // Details go to the logs only, never to the public response.
                Log::error('health.check.failed', ['check' => $check->name(), 'exception' => $exception]);
            }

            $results[] = new HealthCheckResultData($check->name(), $status, Duration::elapsedMilliseconds($start));
        }

        return new HealthReportData($results);
    }
}

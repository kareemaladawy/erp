<?php

declare(strict_types=1);

namespace App\Services\Health;

/**
 * A dependency the application cannot serve traffic without.
 */
interface HealthCheck
{
    public function name(): string;

    /**
     * Throws when the dependency is unreachable or unhealthy.
     */
    public function ping(): void;
}

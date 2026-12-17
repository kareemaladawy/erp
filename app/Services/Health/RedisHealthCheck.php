<?php

declare(strict_types=1);

namespace App\Services\Health;

use Illuminate\Contracts\Redis\Factory as RedisFactory;

/**
 * Redis backs the cache, queues and sessions.
 */
class RedisHealthCheck implements HealthCheck
{
    public function __construct(private readonly RedisFactory $redis) {}

    public function name(): string
    {
        return 'redis';
    }

    public function ping(): void
    {
        $this->redis->connection()->command('ping');
    }
}

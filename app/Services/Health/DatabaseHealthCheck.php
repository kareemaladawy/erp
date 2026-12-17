<?php

declare(strict_types=1);

namespace App\Services\Health;

use Illuminate\Database\ConnectionResolverInterface;
use RuntimeException;

class DatabaseHealthCheck implements HealthCheck
{
    private const string PING_QUERY = 'SELECT 1 AS ok';

    public function __construct(private readonly ConnectionResolverInterface $connections) {}

    public function name(): string
    {
        return 'database';
    }

    /**
     * Round-trips a trivial query on the default connection.
     */
    public function ping(): void
    {
        $result = $this->connections->connection()->selectOne(self::PING_QUERY);

        if ($result === null) {
            throw new RuntimeException('Database ping returned no result.');
        }
    }
}

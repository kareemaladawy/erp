<?php

declare(strict_types=1);

use App\Enums\QueueName;
use Illuminate\Support\Env;

/*
| Workers should listen on every queue in priority order, e.g.
|   php artisan queue:work --queue=inventory,mail,default
| (or run one worker pool per queue to isolate slow mail delivery).
*/
return [

    'default' => Env::getOrFail('QUEUE_CONNECTION'),

    'connections' => [

        // Used by the test suite only.
        'sync' => [
            'driver' => 'sync',
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => QueueName::Default->value,
            'retry_after' => (int) Env::getOrFail('REDIS_QUEUE_RETRY_AFTER'),
            'block_for' => null,
            'after_commit' => true,
        ],

    ],

    'batching' => [
        'database' => Env::getOrFail('DB_CONNECTION'),
        'table' => 'job_batches',
    ],

    'failed' => [
        'driver' => 'database-uuids',
        'database' => Env::getOrFail('DB_CONNECTION'),
        'table' => 'failed_jobs',
    ],

];

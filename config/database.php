<?php

declare(strict_types=1);

use Illuminate\Support\Env;

return [

    'default' => Env::getOrFail('DB_CONNECTION'),

    'connections' => [

        // Used by the test suite (in-memory) only.
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => Env::getOrFail('DB_DATABASE'),
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => Env::getOrFail('DB_HOST'),
            'port' => Env::getOrFail('DB_PORT'),
            'database' => Env::getOrFail('DB_DATABASE'),
            'username' => Env::getOrFail('DB_USERNAME'),
            'password' => Env::getOrFail('DB_PASSWORD'),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => Env::getOrFail('DB_SSLMODE'),
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    'redis' => [

        'client' => Env::getOrFail('REDIS_CLIENT'),

        'options' => [
            'cluster' => 'redis',
            'prefix' => Env::getOrFail('REDIS_PREFIX'),
            'persistent' => false,
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => Env::getOrFail('REDIS_HOST'),
            'username' => env('REDIS_USERNAME'),
            'password' => Env::getOrFail('REDIS_PASSWORD'),
            'port' => Env::getOrFail('REDIS_PORT'),
            'database' => Env::getOrFail('REDIS_DB'),
            'max_retries' => 3,
            'backoff_algorithm' => 'decorrelated_jitter',
            'backoff_base' => 100,
            'backoff_cap' => 1000,
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => Env::getOrFail('REDIS_HOST'),
            'username' => env('REDIS_USERNAME'),
            'password' => Env::getOrFail('REDIS_PASSWORD'),
            'port' => Env::getOrFail('REDIS_PORT'),
            'database' => Env::getOrFail('REDIS_CACHE_DB'),
            'max_retries' => 3,
            'backoff_algorithm' => 'decorrelated_jitter',
            'backoff_base' => 100,
            'backoff_cap' => 1000,
        ],

    ],

];

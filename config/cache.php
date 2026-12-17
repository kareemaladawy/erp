<?php

declare(strict_types=1);

use Illuminate\Support\Env;

return [

    'default' => Env::getOrFail('CACHE_STORE'),

    'stores' => [

        // Used by the test suite only.
        'array' => [
            'driver' => 'array',
            'serialize' => true,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'cache',
            'lock_connection' => 'default',
        ],

    ],

    'prefix' => Env::getOrFail('CACHE_PREFIX'),

];

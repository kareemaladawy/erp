<?php

declare(strict_types=1);

use Illuminate\Support\Env;

/*
| Every value here is required in the environment: there are no fallback
| defaults, and the application refuses to boot (Env::getOrFail throws)
| when a variable is missing, instead of silently running misconfigured.
*/
return [

    'name' => Env::getOrFail('APP_NAME'),

    'env' => Env::getOrFail('APP_ENV'),

    'debug' => (bool) Env::getOrFail('APP_DEBUG'),

    'url' => Env::getOrFail('APP_URL'),

    'timezone' => 'UTC',

    'locale' => Env::getOrFail('APP_LOCALE'),

    'fallback_locale' => Env::getOrFail('APP_FALLBACK_LOCALE'),

    'faker_locale' => Env::getOrFail('APP_FAKER_LOCALE'),

    'cipher' => 'AES-256-CBC',

    'key' => Env::getOrFail('APP_KEY'),

    'previous_keys' => [
        ...array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS'))),
    ],

    'maintenance' => [
        'driver' => Env::getOrFail('APP_MAINTENANCE_DRIVER'),
        'store' => env('APP_MAINTENANCE_STORE'),
    ],

];

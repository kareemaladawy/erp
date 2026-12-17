<?php

declare(strict_types=1);

use Illuminate\Support\Env;

return [

    'driver' => Env::getOrFail('SESSION_DRIVER'),

    'lifetime' => (int) Env::getOrFail('SESSION_LIFETIME'),

    'expire_on_close' => false,

    'encrypt' => (bool) Env::getOrFail('SESSION_ENCRYPT'),

    'files' => storage_path('framework/sessions'),

    'connection' => null,

    'table' => 'sessions',

    'store' => null,

    'lottery' => [2, 100],

    'cookie' => Env::getOrFail('SESSION_COOKIE'),

    'path' => Env::getOrFail('SESSION_PATH'),

    'domain' => Env::getOrFail('SESSION_DOMAIN'),

    'secure' => Env::getOrFail('SESSION_SECURE_COOKIE'),

    'http_only' => true,

    'same_site' => 'lax',

    'partitioned' => false,

];

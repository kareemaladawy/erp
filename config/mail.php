<?php

declare(strict_types=1);

use Illuminate\Support\Env;

return [

    'default' => Env::getOrFail('MAIL_MAILER'),

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => Env::getOrFail('MAIL_HOST'),
            'port' => (int) Env::getOrFail('MAIL_PORT'),
            'username' => Env::getOrFail('MAIL_USERNAME'),
            'password' => Env::getOrFail('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => parse_url((string) Env::getOrFail('APP_URL'), PHP_URL_HOST),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => null,
        ],

        // Used by the test suite only.
        'array' => [
            'transport' => 'array',
        ],

    ],

    'from' => [
        'address' => Env::getOrFail('MAIL_FROM_ADDRESS'),
        'name' => Env::getOrFail('MAIL_FROM_NAME'),
    ],

];

<?php

declare(strict_types=1);

use App\Logging\StructuredJsonFormatter;
use Illuminate\Support\Env;
use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Processor\PsrLogMessageProcessor;

/*
| Every channel writes structured JSON (see StructuredJsonFormatter):
| level, timestamp, message, context and unified metadata (service,
| environment, correlation_id, tenant_id, user_id) on each line.
| In containers use LOG_STACK=stderr; on hosts use daily.
*/
return [

    'default' => Env::getOrFail('LOG_CHANNEL'),

    'deprecations' => [
        'channel' => Env::getOrFail('LOG_DEPRECATIONS_CHANNEL'),
        'trace' => false,
    ],

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) Env::getOrFail('LOG_STACK')),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => Env::getOrFail('LOG_LEVEL'),
            'replace_placeholders' => true,
            'tap' => [StructuredJsonFormatter::class],
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => Env::getOrFail('LOG_LEVEL'),
            'days' => (int) Env::getOrFail('LOG_DAILY_DAYS'),
            'replace_placeholders' => true,
            'tap' => [StructuredJsonFormatter::class],
        ],

        'stderr' => [
            'driver' => 'monolog',
            'level' => Env::getOrFail('LOG_LEVEL'),
            'handler' => StreamHandler::class,
            'handler_with' => [
                'stream' => 'php://stderr',
            ],
            'processors' => [PsrLogMessageProcessor::class],
            'tap' => [StructuredJsonFormatter::class],
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];

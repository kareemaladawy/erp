<?php

declare(strict_types=1);

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\FormattableHandlerInterface;
use Monolog\LogRecord;

/**
 * Logging "tap" applied to every log channel: one JSON object per line with
 * a unified structure:
 *
 *   { "message", "context", "level", "level_name", "channel", "datetime",
 *     "extra": { "service", "environment", "correlation_id", "tenant_id",
 *                "user_id", ... } }
 *
 * Request metadata (correlation/tenant/user ids) comes from Laravel's
 * Context repository, which is merged into `extra` automatically.
 * Exceptions in the context are serialized with their stack trace.
 */
class StructuredJsonFormatter
{
    public function __invoke(Logger $logger): void
    {
        $service = (string) config('app.name');
        $environment = (string) config('app.env');

        foreach ($logger->getHandlers() as $handler) {
            if ($handler instanceof FormattableHandlerInterface) {
                $formatter = new JsonFormatter(JsonFormatter::BATCH_MODE_NEWLINES, appendNewline: true);
                $formatter->includeStacktraces();
                $handler->setFormatter($formatter);
            }
        }

        $logger->pushProcessor(static fn (LogRecord $record): LogRecord => $record->with(extra: [
            'service' => $service,
            'environment' => $environment,
            ...$record->extra,
        ]));
    }
}

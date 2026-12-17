<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Keys stored in Laravel's Context repository. Context values are attached
 * to every log record written during the request (and to queued jobs
 * dispatched from it), giving each log line a unified set of metadata.
 */
final class ContextKey
{
    public const string CORRELATION_ID = 'correlation_id';

    public const string TENANT_ID = 'tenant_id';

    public const string USER_ID = 'user_id';

    public const string ERROR_CODE = 'error_code';
}

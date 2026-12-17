<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Custom HTTP header names used by the API.
 */
final class HttpHeader
{
    public const string CORRELATION_ID = 'X-Correlation-ID';

    public const string TENANT_ID = 'X-Tenant-ID';

    public const string IDEMPOTENCY_KEY = 'Idempotency-Key';

    public const string IDEMPOTENT_REPLAYED = 'Idempotent-Replayed';
}

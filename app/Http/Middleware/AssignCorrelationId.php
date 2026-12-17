<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ContextKey;
use App\Support\FieldLength;
use App\Support\HttpHeader;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accepts the caller's X-Correlation-ID (if well-formed) or generates one,
 * stores it in Context (so it is on every log line and propagates to queued
 * jobs) and echoes it on the response for client-side tracing.
 */
class AssignCorrelationId
{
    private const string VALID_PATTERN = '/^[A-Za-z0-9\-_.]+$/';

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->header(HttpHeader::CORRELATION_ID, '');

        $correlationId = $this->isValid($incoming) ? $incoming : (string) Str::uuid();

        Context::add(ContextKey::CORRELATION_ID, $correlationId);

        $response = $next($request);
        $response->headers->set(HttpHeader::CORRELATION_ID, $correlationId);

        return $response;
    }

    private function isValid(string $value): bool
    {
        return $value !== ''
            && strlen($value) <= FieldLength::CORRELATION_ID
            && preg_match(self::VALID_PATTERN, $value) === 1;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Duration;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Response;

/**
 * One structured log line per request with status and duration — the
 * source for latency percentiles (e.g. the hot-write p95 < 200ms budget)
 * and for tracing a request end to end by correlation id.
 */
class LogRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);

        $response = $next($request);

        $status = $response->getStatusCode();

        Log::log($this->level($status), 'http.request.completed', [
            'method' => $request->method(),
            'path' => $request->path(),
            'route' => $request->route()?->uri(),
            'status' => $status,
            'duration_ms' => Duration::elapsedMilliseconds($start),
            'ip' => $request->ip(),
        ]);

        return $response;
    }

    private function level(int $status): string
    {
        return match (true) {
            $status >= Response::HTTP_INTERNAL_SERVER_ERROR => LogLevel::ERROR,
            $status >= Response::HTTP_BAD_REQUEST => LogLevel::WARNING,
            default => LogLevel::INFO,
        };
    }
}

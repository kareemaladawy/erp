<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\IdempotencyKeyMismatchException;
use App\Exceptions\RequestInProgressException;
use App\Support\CurrentTenant;
use App\Support\Duration;
use App\Support\FieldLength;
use App\Support\HttpHeader;
use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Validation\ValidationException;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prevents duplicate processing of state-changing requests (spec.md Edge
 * Cases: double-submitted stock movements / payments).
 *
 * - With an `Idempotency-Key` header, the first successful response is
 *   stored for 24h and replayed for any retry with the same key (marked
 *   `Idempotent-Replayed: true`). Reusing a key with a different body is
 *   rejected.
 * - Without a key, the request body itself is the key for a short window,
 *   which absorbs accidental double-clicks.
 * - While the first request is still running, duplicates get 409.
 *
 * Only 2xx responses are stored: a failed request can be retried.
 */
class EnsureIdempotency
{
    private const int KEYED_TTL_HOURS = 24;

    private const int UNKEYED_TTL_SECONDS = 5;

    private const int LOCK_SECONDS = 30;

    private const string KEY_PATTERN = '/^[A-Za-z0-9\-_:.]+$/';

    private const string REPLAYED = 'true';

    public function __construct(
        private readonly Repository $cache,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $clientKey = $request->header(HttpHeader::IDEMPOTENCY_KEY);
        $fingerprint = hash('sha256', $request->getContent());

        if (is_string($clientKey)) {
            $this->assertValidKey($clientKey);
        }

        $scope = $this->scope($request, is_string($clientKey) ? $clientKey : $fingerprint);
        $ttl = is_string($clientKey) ? Duration::hours(self::KEYED_TTL_HOURS) : Duration::seconds(self::UNKEYED_TTL_SECONDS);

        $stored = $this->cache->get($scope);
        if (is_array($stored)) {
            return $this->replay($stored, $fingerprint);
        }

        $lock = $this->locks()->lock($scope.':lock', Duration::seconds(self::LOCK_SECONDS));
        if (! $lock->get()) {
            throw new RequestInProgressException;
        }

        try {
            // Re-check: the first request may have finished between our
            // read and acquiring the lock.
            $stored = $this->cache->get($scope);
            if (is_array($stored)) {
                return $this->replay($stored, $fingerprint);
            }

            $response = $next($request);

            if ($response->isSuccessful()) {
                $this->cache->put($scope, [
                    'fingerprint' => $fingerprint,
                    'status' => $response->getStatusCode(),
                    'content' => $response->getContent(),
                    'content_type' => $response->headers->get('Content-Type'),
                ], $ttl);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{fingerprint: string, status: int, content: string, content_type: string|null}  $stored
     */
    private function replay(array $stored, string $fingerprint): Response
    {
        if (! hash_equals($stored['fingerprint'], $fingerprint)) {
            throw new IdempotencyKeyMismatchException;
        }

        return new IlluminateResponse($stored['content'], $stored['status'], array_filter([
            'Content-Type' => $stored['content_type'],
            HttpHeader::IDEMPOTENT_REPLAYED => self::REPLAYED,
        ]));
    }

    private function scope(Request $request, string $key): string
    {
        return 'idempotency:'.hash('sha256', implode('|', [
            $this->currentTenant->check() ? $this->currentTenant->id() : '',
            $request->user()?->getAuthIdentifier(),
            $request->method(),
            $request->path(),
            $key,
        ]));
    }

    private function assertValidKey(string $key): void
    {
        if ($key === '' || strlen($key) > FieldLength::IDEMPOTENCY_KEY || preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw ValidationException::withMessages([
                HttpHeader::IDEMPOTENCY_KEY => 'The idempotency key must be 1-'.FieldLength::IDEMPOTENCY_KEY.' characters of letters, digits, "-", "_", ":" or ".".',
            ]);
        }
    }

    private function locks(): LockProvider
    {
        $store = $this->cache->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('The configured cache store does not support atomic locks.');
        }

        return $store;
    }
}

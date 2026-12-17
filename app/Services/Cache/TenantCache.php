<?php

declare(strict_types=1);

namespace App\Services\Cache;

use App\Enums\CacheNamespace;
use App\Support\CurrentTenant;
use App\Support\Duration;
use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Tenant-scoped read-through cache.
 *
 * Invalidation: every namespace has a version counter that is part of each
 * key. invalidate() bumps the version *after the surrounding transaction
 * commits*, so all keys of the namespace (details and list pages) become
 * unreachable at once and a concurrent reader can never re-cache data from
 * before the commit.
 *
 * Stampede protection: on a miss only one process recomputes the value
 * (atomic lock + double-check); others wait briefly for it. TTLs carry
 * random jitter so keys written together do not all expire together.
 */
class TenantCache
{
    private const int LOCK_SECONDS = 10;

    private const int LOCK_WAIT_SECONDS = 3;

    private const int JITTER_PERCENT = 10;

    private const int PERCENT = 100;

    private const int INITIAL_VERSION = 1;

    public function __construct(
        private readonly Repository $cache,
        private readonly CurrentTenant $currentTenant,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $compute
     * @return T
     */
    public function remember(CacheNamespace $namespace, string $key, int $ttlSeconds, Closure $compute): mixed
    {
        $cacheKey = $this->key($namespace, $key);

        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        try {
            return $this->locks()->lock($cacheKey.':lock', Duration::seconds(self::LOCK_SECONDS))
                ->block(Duration::seconds(self::LOCK_WAIT_SECONDS), function () use ($cacheKey, $ttlSeconds, $compute): mixed {
                    // Another process may have filled the key while we waited.
                    $cached = $this->cache->get($cacheKey);
                    if ($cached !== null) {
                        return $cached;
                    }

                    $value = $compute();
                    $this->cache->put($cacheKey, $value, $this->withJitter($ttlSeconds));

                    return $value;
                });
        } catch (LockTimeoutException) {
            // The lock holder is slow; serve a fresh value without caching.
            return $compute();
        }
    }

    public function invalidate(CacheNamespace $namespace): void
    {
        $versionKey = $this->versionKey($namespace);

        DB::afterCommit(function () use ($versionKey): void {
            $this->cache->add($versionKey, self::INITIAL_VERSION);
            $this->cache->increment($versionKey);
        });
    }

    private function key(CacheNamespace $namespace, string $key): string
    {
        $version = $this->cache->get($this->versionKey($namespace), self::INITIAL_VERSION);

        return "tenant:{$this->currentTenant->id()}:{$namespace->value}:v{$version}:{$key}";
    }

    private function versionKey(CacheNamespace $namespace): string
    {
        return "tenant:{$this->currentTenant->id()}:{$namespace->value}:version";
    }

    private function withJitter(int $ttlSeconds): int
    {
        return $ttlSeconds + random_int(0, intdiv($ttlSeconds * self::JITTER_PERCENT, self::PERCENT));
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

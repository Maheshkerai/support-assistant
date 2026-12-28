<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MaheshKerai\SupportAssistant\Models\BaseModel;
use Throwable;

class Settings
{
    private const CACHE_PREFIX = 'ai_support:settings:v1:';
    private const DEFAULT_TTL_SECONDS = 3600;
    private const LOCK_SECONDS = 5;
    private const LOCK_WAIT_SECONDS = 2;

    /**
     * Per-request in-memory snapshot indexed by database/tenant scope hash.
     *
     * @var array<string, array<string, string|null>>
     */
    private array $memory = [];

    /**
     * Transaction depth where a write occurred, to avoid caching uncommitted rows.
     *
     * @var array<string, int>
     */
    private array $dirtyTransactionLevels = [];

    public function get(string $key, mixed $default = null): mixed
    {
        $raw = $this->loadAllRaw();

        if (!array_key_exists($key, $raw) || $raw[$key] === null) {
            return $default;
        }

        return $this->decodeValue($raw[$key]);
    }

    public function has(string $key): bool
    {
        $raw = $this->loadAllRaw();

        return array_key_exists($key, $raw) && $raw[$key] !== null;
    }

    /**
     * Return all stored settings as a decoded associative array.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $decoded = [];
        foreach ($this->loadAllRaw() as $key => $value) {
            $decoded[$key] = $value === null ? null : $this->decodeValue($value);
        }

        return $decoded;
    }

    public function put(string $key, mixed $value): void
    {
        $this->updateMany([$key => $value]);
    }

    /**
     * Persist multiple settings atomically and refresh the cache once.
     *
     * @param array<string, mixed> $values
     */
    public function putMany(array $values): void
    {
        $this->updateMany($values);
    }

    public function forget(string $key): void
    {
        $this->updateMany([], [$key]);
    }

    /**
     * Delete multiple settings atomically and refresh the cache once.
     *
     * @param list<string> $keys
     */
    public function forgetMany(array $keys): void
    {
        $this->updateMany([], $keys);
    }

    /**
     * Atomically upsert and/or delete settings, then invalidate and refresh only
     * the active database/tenant scope's cache entry once.
     *
     * @param array<string, mixed> $values
     * @param list<string> $forgetKeys
     */
    public function updateMany(array $values, array $forgetKeys = []): void
    {
        $forgetKeys = array_values(array_unique(array_filter(
            array_map(static fn (mixed $key): string => is_string($key) ? $key : '', $forgetKeys),
            static fn (string $key): bool => $key !== '' && !array_key_exists($key, $values)
        )));

        if ($values === [] && $forgetKeys === []) {
            return;
        }

        [$connection, $scope] = $this->resolveContext();
        $now = now();
        $encodedByKey = [];
        $rows = [];

        foreach ($values as $key => $value) {
            $stringKey = (string) $key;
            $encoded = $this->encodeValue($value);
            $encodedByKey[$stringKey] = $encoded;
            $rows[] = [
                'key' => $stringKey,
                'value' => $encoded,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $deleted = 0;
        $connection->transaction(function () use ($connection, $rows, $forgetKeys, &$deleted): void {
            if ($rows !== []) {
                $this->table($connection)->upsert($rows, ['key'], ['value', 'updated_at']);
            }

            if ($forgetKeys !== []) {
                $deleted = $this->table($connection)->whereIn('key', $forgetKeys)->delete();
            }
        });

        if ($rows === [] && $deleted === 0) {
            return;
        }

        $this->afterWrite(
            $connection,
            $scope,
            static function (array &$snapshot) use ($encodedByKey, $forgetKeys): void {
                foreach ($encodedByKey as $key => $encoded) {
                    $snapshot[$key] = $encoded;
                }
                foreach ($forgetKeys as $key) {
                    unset($snapshot[$key]);
                }
            }
        );
    }

    /**
     * Reload all settings from the database and refresh the active scope's cache.
     *
     * @return array<string, mixed>
     */
    public function refreshCache(): array
    {
        [$connection, $scope] = $this->resolveContext();
        $rows = $this->refreshScopeCache($connection, $scope);

        $decoded = [];
        foreach ($rows as $key => $value) {
            $decoded[$key] = $value === null ? null : $this->decodeValue($value);
        }

        return $decoded;
    }

    /**
     * Forget only the active database/tenant scope's cached settings entry.
     */
    public function flushCache(?string $scope = null): void
    {
        if ($scope === null) {
            [, $scope] = $this->resolveContext();
        }

        unset($this->memory[$scope]);
        $this->forgetCacheKey($this->cacheKey($scope));
    }

    /**
     * Clear in-process memoized settings so the next read checks Laravel Cache.
     * Safe to call between queue jobs or long-lived worker requests.
     */
    public function clearMemoized(): void
    {
        $this->memory = [];
    }

    /**
     * Cache key scoped to the active database connection, name, driver, and prefix.
     */
    public function cacheKeyForCurrentConnection(): string
    {
        [, $scope] = $this->resolveContext();

        return $this->cacheKey($scope);
    }

    /**
     * @return array<string, string|null>
     */
    private function loadAllRaw(): array
    {
        [$connection, $scope] = $this->resolveContext();
        $dirtyTransaction = false;

        if (isset($this->dirtyTransactionLevels[$scope])) {
            if ($connection->transactionLevel() < $this->dirtyTransactionLevels[$scope]) {
                // The uncommitted transaction ended (e.g. rolled back). Drop stale state.
                unset($this->dirtyTransactionLevels[$scope], $this->memory[$scope]);
            } else {
                $dirtyTransaction = true;
            }
        }

        if (array_key_exists($scope, $this->memory)) {
            return $this->memory[$scope];
        }

        if (!$this->isCacheEnabled() || $dirtyTransaction) {
            $rows = $this->loadFromDatabase($connection);
            $this->memory[$scope] = $rows;

            return $rows;
        }

        $cache = $this->cache();
        $cacheKey = $this->cacheKey($scope);

        try {
            $cached = $cache->get($cacheKey);
            if (is_array($cached)) {
                $this->memory[$scope] = $cached;

                return $cached;
            }
        } catch (Throwable $e) {
            Log::warning('AI Support settings cache read failed; falling back to database.', [
                'error' => $e->getMessage(),
            ]);
        }

        $rows = $this->loadFromDatabase($connection);
        $this->memory[$scope] = $rows;
        $this->writeCacheKey($cache, $cacheKey, $rows);

        return $rows;
    }

    /**
     * @return array<string, string|null>
     */
    private function loadFromDatabase(Connection $connection): array
    {
        return $this->table($connection)->pluck('value', 'key')->all();
    }

    private function afterWrite(Connection $connection, string $scope, callable $applyMemory): void
    {
        $cacheKey = $this->cacheKey($scope);

        // Immediately drop the old cached snapshot so no reader receives stale values.
        $this->forgetCacheKey($cacheKey);

        if ($connection->transactionLevel() > 0) {
            // Do not publish uncommitted rows into the shared cache.
            $this->dirtyTransactionLevels[$scope] = $connection->transactionLevel();

            if (array_key_exists($scope, $this->memory)) {
                $applyMemory($this->memory[$scope]);
            }

            $connection->afterCommit(function () use ($connection, $scope): void {
                unset($this->dirtyTransactionLevels[$scope], $this->memory[$scope]);
                $this->refreshScopeCache($connection, $scope);
            });

            return;
        }

        unset($this->dirtyTransactionLevels[$scope]);
        $this->refreshScopeCache($connection, $scope);
    }

    /**
     * @return array<string, string|null>
     */
    private function refreshScopeCache(Connection $connection, string $scope): array
    {
        $cacheKey = $this->cacheKey($scope);

        if (!$this->isCacheEnabled()) {
            $rows = $this->loadFromDatabase($connection);
            $this->memory[$scope] = $rows;

            return $rows;
        }

        $cache = $this->cache();
        $lock = $this->acquireLock($cache, $cacheKey . ':lock');

        if ($lock['acquired']) {
            try {
                $rows = $this->loadFromDatabase($connection);
                $this->writeCacheKey($cache, $cacheKey, $rows);
                $this->memory[$scope] = $rows;

                return $rows;
            } catch (Throwable $e) {
                $this->forgetCacheKey($cacheKey);
                unset($this->memory[$scope]);

                throw $e;
            } finally {
                $lock['lock']?->release();
            }
        }

        // Could not obtain a lock (or driver does not support locks): leave cache cleared
        // so the next reader repopulates from the committed database state.
        $this->forgetCacheKey($cacheKey);
        $rows = $this->loadFromDatabase($connection);
        $this->memory[$scope] = $rows;

        return $rows;
    }

    /**
     * @return array{acquired: bool, lock: ?Lock}
     */
    private function acquireLock(CacheRepository $cache, string $lockKey): array
    {
        $store = $cache->getStore();
        if (!$store instanceof LockProvider) {
            return ['acquired' => false, 'lock' => null];
        }

        try {
            $lock = $store->lock($lockKey, self::LOCK_SECONDS);
            $lock->block(self::LOCK_WAIT_SECONDS);

            return ['acquired' => true, 'lock' => $lock];
        } catch (LockTimeoutException) {
            return ['acquired' => false, 'lock' => null];
        } catch (Throwable $e) {
            Log::warning('AI Support settings cache lock failed; falling back to invalidation.', [
                'error' => $e->getMessage(),
            ]);

            return ['acquired' => false, 'lock' => null];
        }
    }

    /**
     * @param array<string, string|null> $rows
     */
    private function writeCacheKey(CacheRepository $cache, string $cacheKey, array $rows): void
    {
        try {
            $ttl = $this->cacheTtl();
            if ($ttl === null) {
                $cache->forever($cacheKey, $rows);
            } else {
                $cache->put($cacheKey, $rows, $ttl);
            }
        } catch (Throwable $e) {
            Log::warning('AI Support settings cache write failed.', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function forgetCacheKey(string $cacheKey): void
    {
        if (!$this->isCacheEnabled()) {
            return;
        }

        try {
            $this->cache()->forget($cacheKey);
        } catch (Throwable $e) {
            Log::warning('AI Support settings cache invalidation failed.', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function isCacheEnabled(): bool
    {
        return (bool) config('ai-support.settings_cache.enabled', true);
    }

    private function cacheTtl(): ?int
    {
        $configured = config('ai-support.settings_cache.ttl', self::DEFAULT_TTL_SECONDS);
        if ($configured === null) {
            return null;
        }

        $ttl = (int) $configured;

        return $ttl > 0 ? $ttl : self::DEFAULT_TTL_SECONDS;
    }

    private function cache(): CacheRepository
    {
        $store = config('ai-support.settings_cache.store');

        return is_string($store) && trim($store) !== ''
            ? Cache::store(trim($store))
            : Cache::store();
    }

    private function cacheKey(string $scope): string
    {
        return self::CACHE_PREFIX . $scope;
    }

    /**
     * Resolve the active database connection and a deterministic tenant/database isolation hash.
     *
     * @return array{0: Connection, 1: string}
     */
    private function resolveContext(): array
    {
        $connection = $this->connection();
        $identity = implode('|', [
            (string) $connection->getDriverName(),
            (string) ($connection->getName() ?? 'default'),
            (string) $connection->getDatabaseName(),
            (string) $connection->getTablePrefix(),
        ]);

        return [$connection, substr(hash('sha256', $identity), 0, 24)];
    }

    private function connection(): Connection
    {
        $name = BaseModel::configuredConnectionName();

        return $name !== null ? DB::connection($name) : DB::connection();
    }

    private function table(?Connection $connection = null): Builder
    {
        return ($connection ?? $this->connection())->table('ai_support_settings');
    }

    private function encodeValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        return $encoded !== false ? $encoded : 'null';
    }

    private function decodeValue(string $value): mixed
    {
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
}

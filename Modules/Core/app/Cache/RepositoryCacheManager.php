<?php

namespace Modules\Core\Cache;

use Closure;
use Illuminate\Contracts\Cache\Repository as CacheStore;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Table-versioned cache. Every cached result embeds the current version of each table it
 * read; changing a version makes the old entries unreachable. Works on any cache store.
 */
class RepositoryCacheManager
{
    private const PREFIX = 'repo:';

    private const WRITE_SQL = '/^\s*(?:insert\s+(?:or\s+\w+\s+|ignore\s+)?into|replace\s+into|merge\s+into|update|delete\s+from|truncate(?:\s+table)?)\s+((?:[`"\[]?\w+[`"\]]?\.)*)[`"\[]?(\w+)/i';

    public function enabled(): bool
    {
        return (bool) config('core.repository.cache.enabled');
    }

    public function store(): CacheStore
    {
        return Cache::store(config('core.repository.cache.store'));
    }

    public function version(string $table): string
    {
        $key = self::PREFIX.'v:'.$table;

        // A random token, not a counter: if the store evicts it, old entries can never come back.
        return $this->store()->get($key) ?? tap((string) Str::ulid(), fn (string $v) => $this->store()->forever($key, $v));
    }

    public function flush(string ...$tables): void
    {
        foreach (array_unique($tables) as $table) {
            $this->store()->forever(self::PREFIX.'v:'.$table, (string) Str::ulid());
        }
    }

    /**
     * @param  list<string>  $tables
     * @param  array<mixed>  $signature
     * @param  Closure(): mixed  $resolve
     */
    public function remember(array $tables, array $signature, int $ttl, Closure $resolve): mixed
    {
        sort($tables);
        $versions = array_map($this->version(...), $tables);
        $key = self::PREFIX.'q:'.hash('sha256', json_encode([$signature, $tables, $versions], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));

        // Only plain arrays and scalars are stored, so no serializable_classes allow-list is needed.
        $hit = $this->store()->get($key);
        if (is_array($hit)) {
            return ModelSnapshot::restore($hit);
        }

        $value = $resolve();
        $this->store()->put($key, ModelSnapshot::take($value), $ttl);

        return $value;
    }

    /**
     * Invalidate from the SQL itself, so query builder, mass updates, pivot sync and raw
     * statements are covered without anyone remembering to flush.
     */
    public function handleQuery(QueryExecuted $event): void
    {
        if (! $this->enabled() || ! preg_match(self::WRITE_SQL, $event->sql, $match)) {
            return;
        }

        $table = $match[2];
        $prefix = $event->connection->getTablePrefix();
        if ($prefix !== '' && str_starts_with($table, $prefix)) {
            $table = substr($table, strlen($prefix));
        }

        if (in_array($table, config('core.repository.cache.ignored_tables'), true)) {
            return;
        }

        $this->flush($table);

        // Again after commit: another request may have cached the old rows in between.
        if ($event->connection->transactionLevel() > 0) {
            $event->connection->afterCommit(fn () => $this->flush($table));
        }
    }
}

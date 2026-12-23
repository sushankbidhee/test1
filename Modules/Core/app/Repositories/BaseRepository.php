<?php

namespace Modules\Core\Repositories;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use LogicException;
use Modules\Core\Cache\QueryInspector;
use Modules\Core\Cache\RepositoryCacheManager;
use Modules\Core\Contracts\Criterion;
use Modules\Core\Contracts\RepositoryInterface;
use Modules\Core\Events\RepositoryBulkWritten;
use Modules\Core\Repositories\Criteria\RequestCriteria;
use Modules\Core\Support\WriteGuards;

/**
 * Fluent methods (with, withCriteria, withoutCache) return a CLONE, so state never leaks
 * from one call, request or queued job into the next.
 */
abstract class BaseRepository implements RepositoryInterface
{
    /** @var array<string, 'like'|'='> column or relation.column => operator used by ?search= */
    protected array $searchable = [];

    /** @var list<string> columns allowed in ?filter[column]= */
    protected array $filterable = [];

    /** @var list<string> columns allowed in ?sort= */
    protected array $sortable = ['created_at'];

    /** @var list<string> relations a client may request with ?include= */
    protected array $includable = [];

    /** @var list<string> relations synced from input keys of the same name */
    protected array $syncable = [];

    protected string $defaultSort = '-created_at';

    /** Opt in. Never enable for payroll, leave balance, bank, identity or health data. */
    protected bool $cacheable = false;

    protected ?int $cacheTtl = null;

    /** @var list<string> extra tables results depend on that cannot be seen in the SQL (e.g. a view) */
    protected array $cacheTables = [];

    /** @var list<Criterion> */
    private array $criteria = [];

    /** @var array<int|string, mixed> */
    private array $relations = [];

    private bool $skipCache = false;

    private ?string $cacheVariant = null;

    public function __construct(
        private readonly RepositoryCacheManager $cache,
        private readonly QueryInspector $inspector,
        private readonly WriteGuards $guards,
    ) {}

    /** @return class-string<Model> */
    abstract public function model(): string;

    // ------------------------------------------------------------------ Fluent modifiers

    public function with(array|string $relations): static
    {
        $copy = clone $this;
        $copy->relations = array_merge($copy->relations, is_string($relations) ? func_get_args() : $relations);

        return $copy;
    }

    public function withCriteria(Criterion ...$criteria): static
    {
        $copy = clone $this;
        $copy->criteria = [...$copy->criteria, ...$criteria];

        return $copy;
    }

    public function withoutCache(): static
    {
        $copy = clone $this;
        $copy->skipCache = true;

        return $copy;
    }

    /**
     * Allows caching with constrained eager loads. The key MUST describe every value the
     * constraint captures, e.g. "department:active=1".
     */
    public function cacheVariant(string $key): static
    {
        $copy = clone $this;
        $copy->cacheVariant = $key;

        return $copy;
    }

    public function query(): Builder
    {
        $query = $this->model()::query()->with($this->relations);

        foreach ($this->criteria as $criterion) {
            $criterion->apply($query, $this);
        }

        return $query;
    }

    // ------------------------------------------------------------------ Reads

    public function all(): Collection
    {
        $query = $this->sorted($this->query());

        return $this->remember($query, 'all', fn () => $query->get());
    }

    public function paginate(?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? config('core.repository.per_page'), config('core.repository.max_per_page')));
        $page = Paginator::resolveCurrentPage();
        $query = $this->sorted($this->query());

        return $this->remember($query, "paginate:$perPage:$page", fn () => $query->paginate($perPage, ['*'], 'page', $page));
    }

    public function paginateByRequest(Request $request): LengthAwarePaginator
    {
        $perPage = is_numeric($request->query('per_page')) ? (int) $request->query('per_page') : null;

        return $this->withCriteria(new RequestCriteria($request))->paginate($perPage)->withQueryString();
    }

    public function find(string $id): ?Model
    {
        $query = $this->query()->whereKey($id);

        return $this->remember($query, 'find', fn () => $query->first());
    }

    public function findOrFail(string $id): Model
    {
        return $this->find($id) ?? throw (new ModelNotFoundException)->setModel($this->model(), [$id]);
    }

    public function findBy(string $column, mixed $value): ?Model
    {
        $query = $this->query()->where($column, $value);

        return $this->remember($query, 'findBy', fn () => $query->first());
    }

    public function findWhere(array $conditions): Collection
    {
        $query = $this->sorted($this->where($this->query(), $conditions));

        return $this->remember($query, 'findWhere', fn () => $query->get());
    }

    public function count(array $conditions = []): int
    {
        $query = $this->where($this->query(), $conditions);

        return $this->remember($query, 'count', fn () => $query->count());
    }

    public function exists(array $conditions): bool
    {
        $query = $this->where($this->query(), $conditions);

        return $this->remember($query, 'exists', fn () => $query->exists());
    }

    /** Value and label pairs for dropdowns. */
    public function options(string $label = 'name', int $limit = 100): SupportCollection
    {
        $query = $this->query();
        $key = $query->getModel()->getKeyName();
        $query->select([$key, $label])->orderBy($label)->limit($limit);

        return $this->remember($query, "options:$label", fn () => $query->get()->toBase()
            ->map(fn (Model $m) => ['value' => (string) $m->getKey(), 'label' => (string) $m->getAttribute($label)]));
    }

    /** Streams large result sets for exports without loading them all. Never cached. */
    public function lazy(int $chunk = 500): LazyCollection
    {
        return $this->query()->lazyById($chunk);
    }

    /** A row lock for balance, numbering and overlap checks. Call inside a transaction. */
    public function lockOrFail(string $id): Model
    {
        return $this->query()->lockForUpdate()->findOrFail($id);
    }

    // ------------------------------------------------------------------ Single writes

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $record = $this->model()::query()->create($data);
            $this->syncRelations($record, $data);

            return $record->refresh();
        });
    }

    public function update(Model|string $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $record = $this->resolve($record);
            $record->fill($data)->save();
            $this->syncRelations($record, $data);

            return $record->refresh();
        });
    }

    /** @param array<string, mixed> $match @param array<string, mixed> $data */
    public function updateOrCreate(array $match, array $data): Model
    {
        return DB::transaction(function () use ($match, $data) {
            $existing = $this->model()::query()->where($match)->lockForUpdate()->first();

            return $existing ? $this->update($existing, $data) : $this->create([...$match, ...$data]);
        });
    }

    public function delete(Model|string $record): void
    {
        DB::transaction(fn () => $this->resolve($record)->delete());
    }

    public function restore(string $id): Model
    {
        $this->assertSoftDeletes();

        return DB::transaction(function () use ($id) {
            $record = $this->model()::query()->onlyTrashed()->findOrFail($id);
            $record->restore();

            return $record;
        });
    }

    // ------------------------------------------------------------------ Bulk writes

    /** @param list<array<string, mixed>> $rows */
    public function insertMany(array $rows, int $chunk = 500): int
    {
        return DB::transaction(function () use ($rows, $chunk) {
            $prepared = array_map($this->prepareRow(...), $rows);

            foreach (array_chunk($prepared, max(1, $chunk)) as $part) {
                $this->model()::query()->insert($part);
            }
            $this->written('insert', [], $prepared);

            return count($prepared);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $uniqueBy  columns with a unique index
     * @param  list<string>  $update  columns to overwrite on conflict
     */
    public function upsertMany(array $rows, array $uniqueBy, array $update, int $chunk = 500): int
    {
        return DB::transaction(function () use ($rows, $uniqueBy, $update, $chunk) {
            $affected = 0;

            foreach (array_chunk($rows, max(1, $chunk)) as $part) {
                // Old rows are needed both for the write guards and for the audit log.
                // Soft-deleted rows count: they still hold the unique key.
                $existing = $this->model()::query()->withoutGlobalScope(SoftDeletingScope::class)->where(function (Builder $q) use ($part, $uniqueBy) {
                    foreach ($part as $row) {
                        $q->orWhere(fn (Builder $one) => $one->where(array_intersect_key($row, array_flip($uniqueBy))));
                    }
                })->lockForUpdate()->get();

                $identity = fn (array $row) => implode('|', array_map(fn ($c) => (string) ($row[$c] ?? ''), $uniqueBy));
                $byKey = $existing->keyBy(fn (Model $m) => $identity($m->getAttributes()));

                $prepared = [];
                foreach ($part as $row) {
                    $old = $byKey->get($identity($row));
                    if ($old) {
                        $this->guards->check('update', (clone $old)->fill($row));
                        // Keep the existing key; a new UUID would be ignored by the database anyway.
                        $prepared[] = $this->prepareRow([...$row, $old->getKeyName() => $old->getKey()], guard: false);
                    } else {
                        $prepared[] = $this->prepareRow($row);
                    }
                }

                $affected += $this->model()::query()->upsert($prepared, $uniqueBy, $update);
                $this->written('upsert', $existing->map->getAttributes()->all(), $prepared);
            }

            return $affected;
        });
    }

    /**
     * @param  array<mixed>  $conditions  must not be empty
     * @param  array<string, mixed>  $values
     */
    public function updateWhere(array $conditions, array $values): int
    {
        return DB::transaction(function () use ($conditions, $values) {
            $records = $this->lockMatching($conditions);
            if ($records->isEmpty()) {
                return 0;
            }

            foreach ($records as $record) {
                $this->guards->check('update', (clone $record)->fill($values));
            }

            $sample = $records->first()->newInstance()->forceFill($values)->getAttributes();
            $count = $this->model()::query()->whereKey($records->modelKeys())->update($sample);
            $this->written('update', $records->map->getAttributes()->all(), [$sample]);

            return $count;
        });
    }

    /** @param array<mixed> $conditions  must not be empty. Soft deletes when the model supports it. */
    public function deleteWhere(array $conditions): int
    {
        return DB::transaction(function () use ($conditions) {
            $records = $this->lockMatching($conditions);
            if ($records->isEmpty()) {
                return 0;
            }

            foreach ($records as $record) {
                $this->guards->check('delete', $record);
            }

            $this->model()::query()->whereKey($records->modelKeys())->delete();
            $this->written('delete', $records->map->getAttributes()->all(), []);

            return $records->count();
        });
    }

    // ------------------------------------------------------------------ Metadata for criteria

    /** @return array<string, 'like'|'='> */
    public function searchable(): array
    {
        return $this->searchable;
    }

    /** @return list<string> */
    public function filterable(): array
    {
        return $this->filterable;
    }

    /** @return list<string> */
    public function sortable(): array
    {
        return $this->sortable;
    }

    /** @return list<string> */
    public function includable(): array
    {
        return $this->includable;
    }

    // ------------------------------------------------------------------ Internals

    /**
     * @template T
     *
     * @param  Closure(): T  $resolve
     * @return T
     */
    protected function remember(Builder $query, string $operation, Closure $resolve): mixed
    {
        // Inside a transaction, rows may still be rolled back, so they are never cached.
        if (! $this->cacheable || $this->skipCache || ! $this->cache->enabled()
            || $query->getModel()->getConnection()->transactionLevel() > 0
            || $query->getQuery()->lock !== null) {
            return $resolve();
        }

        $eager = $this->inspector->eagerSignature($query, $this->cacheVariant !== null);
        $tables = $eager === null ? null : $this->inspector->tables($query);
        if ($tables === null) {
            return $resolve();
        }

        $base = $query->toBase(); // applies global scopes, so company scope is part of the key
        $connection = $query->getModel()->getConnection();

        return $this->cache->remember(
            [...$tables, ...$this->cacheTables],
            [$connection->getName(), static::class, $operation, $base->toSql(), $connection->prepareBindings($base->getBindings()), $eager, $this->cacheVariant],
            $this->cacheTtl ?? config('core.repository.cache.ttl'),
            $resolve,
        );
    }

    /** Applies the default order only when nothing else (e.g. ?sort=) has ordered the query. */
    private function sorted(Builder $query): Builder
    {
        if (empty($query->getQuery()->orders)) {
            $column = ltrim($this->defaultSort, '-');
            $query->orderBy($query->qualifyColumn($column), str_starts_with($this->defaultSort, '-') ? 'desc' : 'asc')
                ->orderBy($query->getModel()->getQualifiedKeyName()); // stable pages
        }

        return $query;
    }

    /** @param array<mixed> $conditions  ['status' => 'x'], ['id' => [..]] or [['date', '>=', $d]] */
    private function where(Builder $query, array $conditions): Builder
    {
        foreach ($conditions as $column => $value) {
            match (true) {
                is_int($column) => $query->where(...$value),
                is_array($value) => $query->whereIn($column, $value),
                default => $query->where($column, $value),
            };
        }

        return $query;
    }

    private function lockMatching(array $conditions): Collection
    {
        if ($conditions === []) {
            throw new InvalidArgumentException('A bulk update or delete needs at least one condition.');
        }

        return $this->where($this->model()::query(), $conditions)->lockForUpdate()->get();
    }

    private function resolve(Model|string $record): Model
    {
        return $record instanceof Model ? $record : $this->model()::query()->lockForUpdate()->findOrFail($record);
    }

    /** Applies casts, mutators, a UUID and timestamps to a row that bypasses model events. */
    private function prepareRow(array $row, bool $guard = true): array
    {
        /** @var Model $model */
        $model = (new ($this->model()))->fill($row);

        if (isset($row[$model->getKeyName()])) {
            $model->setAttribute($model->getKeyName(), $row[$model->getKeyName()]);
        } elseif (method_exists($model, 'newUniqueId')) {
            $model->setAttribute($model->getKeyName(), $model->newUniqueId());
        }

        if ($model->usesTimestamps()) {
            $model->updateTimestamps();
        }

        if ($guard) {
            $this->guards->check('create', $model);
        }

        return $model->getAttributes();
    }

    private function syncRelations(Model $record, array $data): void
    {
        foreach ($this->syncable as $relation) {
            if (array_key_exists($relation, $data)) {
                $record->{$relation}()->sync($data[$relation] ?? []);
            }
        }
    }

    /**
     * @param  'delete'|'insert'|'update'|'upsert'  $operation
     * @param  array<mixed>  $old
     * @param  array<mixed>  $new
     */
    private function written(string $operation, array $old, array $new): void
    {
        event(new RepositoryBulkWritten($this->model(), $operation, array_values($old), array_values($new)));
    }

    private function assertSoftDeletes(): void
    {
        if (! in_array(SoftDeletes::class, class_uses_recursive($this->model()), true)) {
            throw new LogicException($this->model().' does not use SoftDeletes.');
        }
    }
}

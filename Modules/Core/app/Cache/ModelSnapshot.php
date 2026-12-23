<?php

namespace Modules\Core\Cache;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/** Converts query results to plain arrays and back. */
final class ModelSnapshot
{
    /** @return array{type: string, data?: mixed, meta?: array<mixed>} */
    public static function take(mixed $value): array
    {
        return match (true) {
            $value instanceof Model => ['type' => 'model', 'data' => self::dump($value)],
            $value instanceof LengthAwarePaginator => [
                'type' => 'paginator',
                'data' => array_map(self::dump(...), $value->items()),
                'meta' => [$value->total(), $value->perPage(), $value->currentPage(), $value->getPageName()],
            ],
            $value instanceof EloquentCollection => ['type' => 'models', 'data' => array_map(self::dump(...), $value->all())],
            $value instanceof Collection => ['type' => 'collection', 'data' => $value->all()],
            default => ['type' => 'value', 'data' => $value],
        };
    }

    /** @param array{type: string, data?: mixed, meta?: array<mixed>} $snapshot */
    public static function restore(array $snapshot): mixed
    {
        $data = $snapshot['data'] ?? null;

        return match ($snapshot['type']) {
            'model' => self::load($data),
            'models' => self::collection($data),
            'paginator' => new LengthAwarePaginator(
                self::collection($data),
                $snapshot['meta'][0],
                $snapshot['meta'][1],
                $snapshot['meta'][2],
                ['path' => Paginator::resolveCurrentPath(), 'pageName' => $snapshot['meta'][3]],
            ),
            'collection' => new Collection($data),
            default => $data,
        };
    }

    /** @param list<array<mixed>> $rows */
    private static function collection(array $rows): EloquentCollection
    {
        $models = array_map(self::load(...), $rows);

        return $models === [] ? new EloquentCollection : $models[0]->newCollection($models);
    }

    /** @return array<string, mixed> */
    private static function dump(Model $model): array
    {
        $relations = [];
        foreach ($model->getRelations() as $name => $related) {
            $relations[$name] = match (true) {
                $related instanceof Model => ['one', self::dump($related)],
                $related instanceof EloquentCollection => ['many', array_map(self::dump(...), $related->all())],
                default => ['none', null],
            };
        }

        return [
            'class' => $model::class,
            'table' => $model->getTable(),
            'connection' => $model->getConnectionName(),
            'attributes' => $model->getAttributes(),
            'relations' => $relations,
        ];
    }

    /** @param array<string, mixed> $row */
    private static function load(array $row): Model
    {
        $class = $row['class'];

        if (is_a($class, Pivot::class, true)) {
            $model = (new $class)->setTable($row['table'])->setConnection($row['connection']);
            $model->setRawAttributes($row['attributes'], true);
            $model->exists = true;
        } else {
            $model = (new $class)->newFromBuilder($row['attributes'], $row['connection']);
        }

        foreach ($row['relations'] as $name => [$kind, $related]) {
            $model->setRelation($name, match ($kind) {
                'one' => self::load($related),
                'many' => self::collection($related),
                default => null,
            });
        }

        return $model;
    }
}

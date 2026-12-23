<?php

namespace Modules\Core\Cache;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use ReflectionFunction;

/**
 * Works out, per query, what it depends on and whether it can be cached safely.
 * Each operation therefore depends only on the tables it actually reads.
 */
final class QueryInspector
{
    /**
     * A stable signature of the eager loads, or null when one carries a custom constraint
     * that cannot be fingerprinted (two different closures would look identical).
     *
     * @return array<string, mixed>|null
     */
    public function eagerSignature(Builder $query, bool $hasVariant): ?array
    {
        $signature = [];

        foreach ($query->getEagerLoads() as $name => $constraint) {
            $print = $this->fingerprint($constraint);
            if ($print === null && ! $hasVariant) {
                return null;
            }
            $signature[$name] = $print;
        }

        ksort($signature);

        return $signature;
    }

    /** @return list<string>|null  null when a dependency cannot be known (morphTo). */
    public function tables(Builder $query): ?array
    {
        $tables = $this->tablesInSql($query);

        foreach (array_keys($query->getEagerLoads()) as $path) {
            $model = $query->getModel();

            foreach (explode('.', $path) as $segment) {
                $relation = Relation::noConstraints(fn () => $model->newInstance()->{$segment}());
                if ($relation instanceof MorphTo) {
                    return null;
                }
                $tables = [...$tables, ...$this->tablesOfRelation($relation)];
                $model = $relation->getRelated();
            }
        }

        return array_values(array_unique($tables));
    }

    /** @return list<string> */
    private function tablesOfRelation(Relation $relation, int $depth = 0): array
    {
        $query = $relation->getQuery();
        $tables = $this->tablesInSql($query);

        // Relations that the related model always loads through its own $with.
        foreach (array_keys($depth < 2 ? $query->getEagerLoads() : []) as $name) {
            $segment = explode('.', $name)[0];
            /** @var Model $related */
            $related = $relation->getRelated();
            $nested = Relation::noConstraints(fn () => $related->newInstance()->{$segment}());
            $tables = [...$tables, ...$this->tablesOfRelation($nested, $depth + 1)];
        }

        return $tables;
    }

    /** @return list<string> */
    private function tablesInSql(Builder $query): array
    {
        preg_match_all('/\b(?:from|join)\s+[`"\[]?(\w+)/i', $query->toBase()->toSql(), $matches);

        $prefix = $query->getModel()->getConnection()->getTablePrefix();

        return array_values(array_unique(array_map(
            fn (string $t) => $prefix !== '' && str_starts_with($t, $prefix) ? substr($t, strlen($prefix)) : $t,
            $matches[1],
        )));
    }

    /**
     * Only closures that Eloquent builds itself ('parent', 'parent:id,name') are trusted.
     *
     * @return array<mixed>|null
     */
    private function fingerprint(Closure $closure): ?array
    {
        $reflection = new ReflectionFunction($closure);

        if (! str_ends_with(str_replace('\\', '/', (string) $reflection->getFileName()), 'Database/Eloquent/Builder.php')) {
            return null;
        }

        $values = [];
        foreach ($reflection->getStaticVariables() as $name => $value) {
            foreach (is_array($value) ? $value : [$value] as $item) {
                $print = $item instanceof Closure ? $this->fingerprint($item) : $item;
                if ($print === null && $item !== null) {
                    return null;
                }
                $values[$name][] = $print;
            }
        }

        return $values;
    }
}

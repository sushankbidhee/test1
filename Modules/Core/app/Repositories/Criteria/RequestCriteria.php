<?php

namespace Modules\Core\Repositories\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Core\Contracts\Criterion;
use Modules\Core\Repositories\BaseRepository;

/**
 * Turns the query string into query constraints, limited to what the repository allows.
 *
 *   ?search=ram                              any searchable column
 *   ?search=name:ram;code:HR&searchJoin=and  specific columns (default join: or)
 *   ?searchFields=name:=;code                narrow the columns or operator
 *   ?filter[status]=active   ?filter[status][]=a   ?filter[joined_at][from]=2026-01-01
 *   ?sort=-created_at,name   (or ?orderBy=name&sortedBy=desc)
 *   ?include=parent
 */
final readonly class RequestCriteria implements Criterion
{
    private const MAX_TERM = 100;

    public function __construct(private Request $request) {}

    public function apply(Builder $query, BaseRepository $repository): void
    {
        $this->search($query, $repository);
        $this->filter($query, $repository->filterable());
        $this->sort($query, $repository->sortable());

        $include = array_intersect($this->list('include', ','), $repository->includable());
        if ($include !== []) {
            $query->with($include);
        }
    }

    private function search(Builder $query, BaseRepository $repository): void
    {
        $search = $this->text('search');
        $allowed = $repository->searchable();
        if ($search === '' || $allowed === []) {
            return;
        }

        if ($requested = $this->list('searchFields', ';')) {
            $narrowed = [];
            foreach ($requested as $item) {
                [$field, $operator] = array_pad(explode(':', $item, 2), 2, null);
                if (isset($allowed[$field])) {
                    $narrowed[$field] = in_array($operator, ['like', '='], true) ? $operator : $allowed[$field];
                }
            }
            $allowed = $narrowed ?: $allowed;
        }

        $pairs = [];
        foreach (explode(';', $search) as $part) {
            [$field, $value] = array_pad(explode(':', $part, 2), 2, null);
            if ($value !== null && isset($allowed[$field]) && trim($value) !== '') {
                $pairs[] = [$field, trim($value)];
            }
        }
        $term = $pairs === [] ? $search : null;
        $join = $term === null && strtolower($this->text('searchJoin')) === 'and' ? 'and' : 'or';

        // One wrapping group, so an OR can never escape company scope or other conditions.
        $query->where(function (Builder $group) use ($pairs, $term, $allowed, $join) {
            foreach ($term !== null ? array_map(fn ($f) => [$f, $term], array_keys($allowed)) : $pairs as [$field, $value]) {
                $this->match($group, $field, $allowed[$field], $value, $join);
            }
        });
    }

    private function match(Builder $query, string $field, string $operator, string $value, string $boolean): void
    {
        $condition = function (Builder $q, string $column, string $bool) use ($operator, $value) {
            $column = $q->qualifyColumn($column);
            if ($operator === '=') {
                $q->where($column, '=', $value, $bool);

                return;
            }
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($value));
            $q->whereRaw('LOWER('.$q->getQuery()->getGrammar()->wrap($column).") LIKE ? ESCAPE '!'", ["%$escaped%"], $bool);
        };

        if (str_contains($field, '.')) {
            $query->has(Str::beforeLast($field, '.'), '>=', 1, $boolean, fn (Builder $q) => $condition($q, Str::afterLast($field, '.'), 'and'));
        } else {
            $condition($query, $field, $boolean);
        }
    }

    /** @param list<string> $allowed */
    private function filter(Builder $query, array $allowed): void
    {
        $filters = $this->request->query('filter');
        if (! is_array($filters)) {
            return;
        }

        foreach ($filters as $field => $value) {
            if (! in_array($field, $allowed, true) || $value === '' || $value === null) {
                continue;
            }
            $column = $query->qualifyColumn($field);

            if (! is_array($value)) {
                $value === 'null' ? $query->whereNull($column) : $query->where($column, $value);
            } elseif (isset($value['from']) || isset($value['to'])) {
                if (isset($value['from']) && is_string($value['from'])) {
                    $query->where($column, '>=', $value['from']);
                }
                if (isset($value['to']) && is_string($value['to'])) {
                    // A plain date includes the whole of that day.
                    preg_match('/^\d{4}-\d{2}-\d{2}$/', $value['to'])
                        ? $query->whereDate($column, '<=', $value['to'])
                        : $query->where($column, '<=', $value['to']);
                }
            } else {
                $query->whereIn($column, array_values(array_filter($value, 'is_scalar')));
            }
        }
    }

    /** @param list<string> $allowed */
    private function sort(Builder $query, array $allowed): void
    {
        $sorts = $this->list('sort', ',');
        if ($sorts === [] && $this->text('orderBy') !== '') {
            $sorts = [(strtolower($this->text('sortedBy')) === 'desc' ? '-' : '').$this->text('orderBy')];
        }

        $applied = false;
        foreach ($sorts as $sort) {
            $field = ltrim($sort, '-');
            if (in_array($field, $allowed, true)) {
                $query->orderBy($query->qualifyColumn($field), str_starts_with($sort, '-') ? 'desc' : 'asc');
                $applied = true;
            }
        }

        if ($applied) {
            $query->orderBy($query->getModel()->getQualifiedKeyName());
        }
    }

    private function text(string $key): string
    {
        $value = $this->request->query($key);

        return is_string($value) ? trim(mb_substr($value, 0, self::MAX_TERM)) : '';
    }

    /** @return list<string> */
    private function list(string $key, string $separator): array
    {
        return array_values(array_filter(array_map('trim', explode($separator, $this->text($key)))));
    }
}

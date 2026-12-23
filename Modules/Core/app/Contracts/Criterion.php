<?php

namespace Modules\Core\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Repositories\BaseRepository;

/** A reusable, composable piece of a query. */
interface Criterion
{
    public function apply(Builder $query, BaseRepository $repository): void;
}

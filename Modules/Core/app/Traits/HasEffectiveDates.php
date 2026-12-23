<?php

namespace Modules\Core\Traits;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/** For history and rule tables with effective_from and a nullable effective_to (inclusive). */
trait HasEffectiveDates
{
    public function scopeEffectiveOn(Builder $query, DateTimeInterface|string $date): void
    {
        $this->scopeEffectiveBetween($query, $date, $date);
    }

    /** Rows whose period overlaps [from, to]. A null $to means open ended. */
    public function scopeEffectiveBetween(Builder $query, DateTimeInterface|string $from, DateTimeInterface|string|null $to = null): void
    {
        $query->when($to !== null, fn (Builder $q) => $q->whereDate($this->qualifyColumn('effective_from'), '<=', $to))
            ->where(fn (Builder $q) => $q
                ->whereNull($this->qualifyColumn('effective_to'))
                ->orWhereDate($this->qualifyColumn('effective_to'), '>=', $from));
    }
}

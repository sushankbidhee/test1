<?php

namespace Modules\Core\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Vetoes a write by throwing BusinessException. The fiscal-year lock is one of these.
 * Register with WriteGuards::add(). Guards run for single saves AND repository bulk writes.
 */
interface WriteGuard
{
    /**
     * @param  'create'|'update'|'delete'|'restore'  $operation
     * @param  Model  $record  For updates, getOriginal() holds the old values.
     */
    public function check(string $operation, Model $record): void;
}

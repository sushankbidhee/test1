<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Every HR model extends this: ordered UUID keys and the write guards. */
abstract class BaseModel extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        $check = static fn (string $operation) => static function (Model $model) use ($operation): void {
            app(WriteGuards::class)->check($operation, $model);
        };

        static::creating($check('create'));
        static::updating($check('update'));
        static::deleting($check('delete'));

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::registerModelEvent('restoring', $check('restore'));
        }
    }
}

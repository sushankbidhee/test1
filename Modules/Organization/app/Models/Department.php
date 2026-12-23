<?php

namespace Modules\Organization\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Models\BaseModel;
use Modules\Organization\Enums\DepartmentStatus;

#[Fillable('code', 'name', 'name_ne', 'description', 'parent_id', 'status')]
class Department extends BaseModel
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['status' => DepartmentStatus::class];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}

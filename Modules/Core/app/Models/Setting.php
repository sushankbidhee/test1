<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable('key', 'value')]
class Setting extends BaseModel
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];
}

<?php

namespace Modules\Core\Support;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\Contracts\WriteGuard;

class WriteGuards
{
    /** @var list<class-string<WriteGuard>> */
    private array $guards = [];

    /** @param class-string<WriteGuard> $guard */
    public function add(string $guard): void
    {
        $this->guards[] = $guard;
    }

    public function isEmpty(): bool
    {
        return $this->guards === [];
    }

    public function check(string $operation, Model $record): void
    {
        foreach ($this->guards as $guard) {
            app($guard)->check($operation, $record);
        }
    }
}

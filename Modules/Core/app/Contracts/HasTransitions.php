<?php

namespace Modules\Core\Contracts;

/** Implemented by status enums. */
interface HasTransitions
{
    /** @return list<self> */
    public function transitions(): array;
}

<?php

namespace Modules\Organization\DTO;

use Modules\Core\DTO\BaseDTO;

final readonly class DepartmentDTO extends BaseDTO
{
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $nameNe = null,
        public ?string $description = null,
        public ?string $parentId = null,
        public ?string $status = null,
    ) {}
}

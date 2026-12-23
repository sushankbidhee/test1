<?php

namespace Modules\Organization\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\Exceptions\BusinessException;
use Modules\Core\Services\BaseService;

class DepartmentService extends BaseService
{
    public function __construct(
        private readonly DepartmentRepository $departments
    ) {
        parent::__construct($departments);
    }

    protected function beforeUpdate(Model $record, array $data): array
    {
        $this->assertNoCycle($record, $data['parent_id'] ?? null);

        return $data;
    }

    protected function beforeDelete(Model $record): void
    {
        if ($this->departments->withoutCache()->exists(['parent_id' => $record->getKey()])) {
            throw new BusinessException(__('organization.errors.has_children'));
        }
    }

    private function assertNoCycle(Model $record, ?string $parentId): void
    {
        $seen = [];
        while ($parentId !== null && ! isset($seen[$parentId])) {
            if ($parentId === $record->getKey()) {
                throw new BusinessException(__('organization.errors.cycle'));
            }
            $seen[$parentId] = true;
            $parentId = $this->departments->withoutCache()->find($parentId)?->getAttribute('parent_id');
        }
    }
}

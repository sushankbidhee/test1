<?php

namespace Modules\Organization\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\Organization\Models\Department;

class DepartmentRepository extends BaseRepository
{
    protected array $searchable = ['code' => 'like', 'name' => 'like', 'name_ne' => 'like', 'parent.name' => 'like'];

    protected array $filterable = ['status', 'parent_id'];

    protected array $sortable = ['code', 'name', 'status', 'created_at'];

    protected array $includable = ['parent'];

    protected string $defaultSort = 'name';

    protected bool $cacheable = true; // reference data, read far more than written

    public function model(): string
    {
        return Department::class;
    }
}

<?php

namespace Modules\Organization\Http\Controllers\Api;

use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\Api\BaseApiController;
use Modules\Core\Services\BaseService;
use Modules\Organization\Http\Requests\DepartmentRequest;
use Modules\Organization\Services\DepartmentService;
use Modules\Organization\Transformers\DepartmentResource;

class DepartmentController extends BaseApiController
{
    protected string $permission = 'departments';

    protected string $modelName = 'organization.department';

    protected string $resource = DepartmentResource::class;

    protected string $request = DepartmentRequest::class;

    public function __construct(private readonly DepartmentService $departments) {}

    protected function service(): BaseService
    {
        return $this->departments;
    }
}

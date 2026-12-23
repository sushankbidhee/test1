<?php

namespace Modules\Organization\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Core\Http\Requests\BaseRequest;
use Modules\Organization\DTO\DepartmentDTO;
use Modules\Organization\Enums\DepartmentStatus;

class DepartmentRequest extends BaseRequest
{
    protected string $permission = 'departments';

    protected ?string $dto = DepartmentDTO::class;

    protected function store(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', $this->unique('departments', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'name_ne' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'uuid', Rule::exists('departments', 'id')->withoutTrashed()],
            'status' => ['required', Rule::enum(DepartmentStatus::class)],
        ];
    }
}

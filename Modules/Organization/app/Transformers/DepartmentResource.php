<?php

namespace Modules\Organization\Transformers;

use Illuminate\Http\Request;
use Modules\Core\Transformers\BaseResource;

class DepartmentResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return $this->convert($request, [
            'code' => $this->resource->code,
            'name' => $this->resource->name,
            'name_ne' => $this->resource->name_ne,
            'description' => $this->resource->description,
            'parent_id' => $this->resource->parent_id,
            'parent' => $this->whenLoaded('parent', fn () => $this->resource->parent?->only(['id', 'name'])),
            'status' => $this->resource->status->value,
        ]);
    }
}

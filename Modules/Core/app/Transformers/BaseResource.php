<?php

namespace Modules\Core\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class BaseResource extends JsonResource
{
    /** @param array<string, mixed> $attributes */
    protected function convert(Request $request, array $attributes): array
    {
        return [
            'id' => (string) $this->resource->getKey(),
            ...$attributes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}

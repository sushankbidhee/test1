<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ThemeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function store(): array
    {
        $rules = [
            'radius' => ['required', 'numeric', 'between:0,1.5'],
            'font_size' => ['required', Rule::in(array_keys(config('core.theme.font_sizes')))],
        ];
        foreach (['light', 'dark'] as $mode) {
            foreach (ThemeService::COLORS as $color) {
                $rules["$mode.$color"] = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];
            }
        }

        return $rules;
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('settings.update');
    }
}

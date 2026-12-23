<?php

namespace Modules\Core\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Modules\Core\Http\Middleware\SetLocale;
use Modules\Core\Http\Requests\ThemeRequest;
use Modules\Core\Services\ThemeService;

class SettingController extends Controller
{
    public function __construct(private readonly ThemeService $theme) {}

    public function updateTheme(ThemeRequest $request): JsonResponse
    {
        $this->theme->save($request->validated());

        return response()->json(['success' => true, 'message' => __('core.saved'), 'data' => $this->theme->get()]);
    }

    public function resetTheme(): JsonResponse
    {
        Gate::authorize('settings.update');
        $this->theme->reset();

        return response()->json(['success' => true, 'message' => __('core.saved'), 'data' => $this->theme->get()]);
    }

    public function updateLocale(Request $request): JsonResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(SetLocale::LOCALES)]]);
        $request->user()->forceFill($data)->save();

        return response()->json(['success' => true, 'message' => null, 'data' => $data]);
    }
}

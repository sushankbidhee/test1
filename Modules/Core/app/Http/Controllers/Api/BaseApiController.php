<?php

namespace Modules\Core\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Gate;
use Modules\Core\Http\Requests\BaseRequest;
use Modules\Core\Services\BaseService;

/**
 * Full CRUD. A subclass only names its classes. Errors need no try/catch: validation,
 * authorization, not-found and BusinessException are all rendered as JSON by the framework.
 */
abstract class BaseApiController extends Controller
{
    protected string $permission;

    /** Translation key for the record name, e.g. "organization.department". */
    protected string $modelName;

    /** @var class-string<BaseResource> */
    protected string $resource;

    /** @var class-string<BaseRequest> */
    protected string $request;

    abstract protected function service(): BaseService;

    public function index(Request $request): ResourceCollection
    {
        $this->allow('view');

        return $this->resource::collection($this->service()->list($request))->additional(['success' => true]);
    }

    public function options(): JsonResponse
    {
        $this->allow('view');

        return $this->successResponse($this->service()->options());
    }

    public function show(string $id): JsonResponse
    {
        $this->allow('view');

        return $this->successResponse($this->resource::make($this->service()->find($id)));
    }

    public function store(): JsonResponse
    {
        $record = $this->service()->create($this->validatedRequest()->dto());

        return $this->successResponse($this->resource::make($record), $this->lang('core.created'), 201);
    }

    public function update(string $id): JsonResponse
    {
        $record = $this->service()->update($id, $this->validatedRequest()->dto());

        return $this->successResponse($this->resource::make($record), $this->lang('core.updated'));
    }

    public function destroy(string $id): JsonResponse
    {
        $this->allow('delete');
        $this->service()->delete($id);

        return $this->successResponse(null, $this->lang('core.deleted'));
    }

    public function destroyMany(Request $request): JsonResponse
    {
        $this->allow('delete');
        $ids = $request->validate(['ids' => ['required', 'array', 'max:100'], 'ids.*' => ['required', 'uuid', 'distinct']])['ids'];
        $this->service()->deleteMany($ids);

        return $this->successResponse(null, $this->lang('core.deleted'));
    }

    public function restore(string $id): JsonResponse
    {
        $this->allow('delete');

        return $this->successResponse($this->resource::make($this->service()->restore($id)), $this->lang('core.restored'));
    }

    protected function successResponse(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function lang(string $key): string
    {
        return __($key, ['name' => __($this->modelName)]);
    }

    protected function allow(string $action): void
    {
        Gate::authorize("{$this->permission}.$action");
    }

    private function validatedRequest(): BaseRequest
    {
        return app($this->request); // resolving a FormRequest authorizes and validates it
    }
}

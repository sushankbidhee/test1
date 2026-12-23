<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Renders screens only. No queries and no data changes here: pages load data from the API. */
abstract class BasePageController extends Controller
{
    protected string $permission;

    /** e.g. "Organization::Departments" */
    protected string $page;

    public function index(): Response
    {
        return $this->render('view', 'Index');
    }

    public function create(): Response
    {
        return $this->render('create', 'Create');
    }

    public function edit(string $id): Response
    {
        return $this->render('update', 'Edit', ['id' => $id]);
    }

    private function render(string $action, string $view, array $props = []): Response
    {
        Gate::authorize("{$this->permission}.$action");

        return Inertia::render("{$this->page}/$view", $props);
    }
}

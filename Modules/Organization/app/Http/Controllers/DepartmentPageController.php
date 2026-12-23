<?php

namespace Modules\Organization\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\BasePageController;

class DepartmentPageController extends BasePageController
{
    protected string $permission = 'departments';

    protected string $page = 'Organization::Departments';
}

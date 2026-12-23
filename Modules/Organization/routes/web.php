<?php

use Illuminate\Support\Facades\Route;
use Modules\Organization\Http\Controllers\DepartmentPageController;
use Modules\Organization\Http\Controllers\OrganizationController;

// Route::resource('organizations', OrganizationController::class)->only('index')->names('organization');

Route::pages('departments', DepartmentPageController::class);

<?php

use Illuminate\Support\Facades\Route;
use Modules\Organization\Http\Controllers\Api\DepartmentController;
use Modules\Organization\Http\Controllers\OrganizationController;

// Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
//     Route::apiResource('organizations', OrganizationController::class)->only('index')->names('organization');
// });

Route::crud('departments', DepartmentController::class);

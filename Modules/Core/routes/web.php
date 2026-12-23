<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\Core\Http\Controllers\CoreController;

// Route::resource('cores', CoreController::class)->only('index')->names('core');

Route::get('settings/branding', fn () => Inertia::render('Core::Branding'))
    ->middleware('can:settings.update')
    ->name('settings.branding');

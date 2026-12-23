<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\Api\SettingController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::put('settings/theme', [SettingController::class, 'updateTheme'])->name('settings.theme.update');
Route::delete('settings/theme', [SettingController::class, 'resetTheme'])->name('settings.theme.reset');
Route::put('settings/locale', [SettingController::class, 'updateLocale'])->name('settings.locale.update');

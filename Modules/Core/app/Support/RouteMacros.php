<?php

namespace Modules\Core\Support;

use Illuminate\Support\Facades\Route;

final class RouteMacros
{
    public static function register(): void
    {
        Route::macro('crud', function (string $uri, string $controller) {
            Route::prefix($uri)->name("$uri.")->controller($controller)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('options', 'options')->name('options');
                Route::delete('/', 'destroyMany')->name('destroy-many');
                Route::get('{id}', 'show')->whereUuid('id')->name('show');
                Route::match(['put', 'patch'], '{id}', 'update')->whereUuid('id')->name('update');
                Route::delete('{id}', 'destroy')->whereUuid('id')->name('destroy');
                Route::post('{id}/restore', 'restore')->whereUuid('id')->name('restore');
            });
        });

        Route::macro('pages', function (string $uri, string $controller) {
            Route::prefix($uri)->name("$uri.")->controller($controller)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('create', 'create')->name('create');
                Route::get('{id}/edit', 'edit')->whereUuid('id')->name('edit');
            });
        });
    }
}

<?php

namespace Modules\Core\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Core';

    /**
     * Register any model bindings or pattern based filters before the routes load.
     *
     * The routes load after the application's routes, unless Laravel uses the route cache.
     */
    public function boot(): void
    {

        $path = module_path($this->name, '/lang');
        $this->loadJsonTranslationsFrom("$path/lang");

        if (! $this->app->routesAreCached()) {
            $this->app->booted(fn () => $this->map());
        }
    }

    /**
     * Define the routes for the application.
     */
    public function map(): void
    {
        $this->mapApiRoutes();
        $this->mapWebRoutes();
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     */
    protected function mapWebRoutes(): void
    {
        // Route::middleware('web')->group(module_path($this->name, '/routes/web.php')); // Default code
        Route::middleware(['web', 'auth', 'verified'])->group(module_path($this->name, '/routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     */
    protected function mapApiRoutes(): void
    {
        // Route::middleware('api')->prefix('api')->name('api.')->group(module_path($this->name, '/routes/api.php')); // Default Code
        Route::middleware(['api', 'auth:sanctum', 'locale', 'throttle:api'])->prefix('api')->name('api.')->group(module_path($this->name, '/routes/api.php'));
    }
}

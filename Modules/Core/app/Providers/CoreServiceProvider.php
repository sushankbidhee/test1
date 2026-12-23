<?php

namespace Modules\Core\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Core\Cache\RepositoryCacheManager;
use Modules\Core\Console\FlushRepositoryCacheCommand;
use Modules\Core\Console\MakeCrudCommand;
use Modules\Core\Http\Middleware\SetLocale;
use Modules\Core\Support\ModuleRegistry;
use Modules\Core\Support\RouteMacros;
use Modules\Core\Support\WriteGuards;

class CoreServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Core';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'core';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        MakeCrudCommand::class,
        FlushRepositoryCacheCommand::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:core:{key}".
     *
     * @var array<string, class-string|array{0: class-string, 1?: array<string, mixed>}>
     */
    // protected array $healthIndicators = [];

    /**
     * Define module schedules.
     *
     * @param $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }

    public function register(): void
    {
        parent::register();

        $this->app->singleton(ModuleRegistry::class);
        $this->app->singleton(WriteGuards::class);
        $this->app->singleton(RepositoryCacheManager::class);

        RouteMacros::register(); // your two macros, moved into their own class
    }

    public function boot(): void
    {
        parent::boot();

        $this->app['router']->aliasMiddleware('locale', SetLocale::class);

        $this->configureRateLimiting();
        $this->registerCacheInvalidation();
        $this->registerAbilities();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }

    private function registerCacheInvalidation(): void
    {
        Event::listen(QueryExecuted::class, fn (QueryExecuted $event) =>
            $this->app->make(RepositoryCacheManager::class)->handleQuery($event));
    }

    private function registerAbilities(): void
    {
        $this->app->booted(function () {
            foreach ($this->app->make(ModuleRegistry::class)->abilities() as $ability) {
                Gate::define($ability, fn (User $user) => (bool) $user->is_super_admin);
            }
        });
    }
}

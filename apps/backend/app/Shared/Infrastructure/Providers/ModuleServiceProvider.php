<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base class for module service providers.
 *
 * Each module registers its own bindings and routes through a provider that
 * extends this class and is listed in bootstrap/providers.php.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * URI prefix and route-name prefix of the current API version.
     */
    protected const string API_PREFIX = 'api/v1';

    protected const string API_ROUTE_NAME_PREFIX = 'api.v1.';

    /**
     * Mounts a module's routes file under the versioned API prefix with the "api" middleware group.
     */
    protected function registerApiRoutes(string $routesFile): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware('api')
            ->prefix(static::API_PREFIX)
            ->name(static::API_ROUTE_NAME_PREFIX)
            ->group($routesFile);
    }
}

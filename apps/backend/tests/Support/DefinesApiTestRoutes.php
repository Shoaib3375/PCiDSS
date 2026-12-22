<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Support\Facades\Route;

/**
 * Registers throwaway routes under /api/v1/_test with the same middleware
 * group that module routes use, for testing cross-cutting API behavior.
 */
trait DefinesApiTestRoutes
{
    protected function defineApiTestRoutes(Closure $routes): void
    {
        Route::middleware('api')->prefix('api/v1/_test')->group($routes);
    }
}

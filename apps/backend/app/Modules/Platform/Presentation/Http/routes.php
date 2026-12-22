<?php

declare(strict_types=1);

use App\Modules\Platform\Presentation\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Mounted under /api/v1 by PlatformServiceProvider.

// Not rate limited: the limiter stores its counters in Redis, so throttling this
// route would turn a Redis outage into a 500 instead of the 503 it must report.
Route::get('health', HealthController::class)
    ->withoutMiddleware('throttle:api')
    ->name('platform.health');

<?php

declare(strict_types=1);

use App\Shared\Http\Exceptions\ApiExceptionRenderer;
use App\Shared\Http\Middleware\AssignCorrelationId;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// API routes are registered by each module's service provider under /api/v1
// (see App\Shared\Infrastructure\Providers\ModuleServiceProvider).

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First global middleware, so every response and log entry carries the ID.
        $middleware->prepend(AssignCorrelationId::class);

        // Applies the "api" rate limiter (defined in AppServiceProvider) to the api group.
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(
            fn (Throwable $exception, Request $request) => app(ApiExceptionRenderer::class)($exception, $request),
        );
    })->create();

<?php

declare(strict_types=1);

namespace App\Modules\Platform\Presentation\Http\Controllers;

use App\Modules\Platform\Application\Queries\CheckSystemHealth;
use App\Modules\Platform\Presentation\Http\Resources\SystemHealthResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /api/v1/health: readiness of the API and its dependencies.
 *
 * Responds 200 when every check passes and 503 when any check fails, so load
 * balancers and orchestrators can act on the status code alone.
 */
final class HealthController
{
    public function __invoke(CheckSystemHealth $checkSystemHealth): JsonResponse
    {
        $health = $checkSystemHealth();

        return SystemHealthResource::make($health)
            ->response()
            ->setStatusCode($health->isHealthy() ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE)
            ->header('Cache-Control', 'no-store');
    }
}

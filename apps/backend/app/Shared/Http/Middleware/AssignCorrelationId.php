<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request a correlation ID that ties together the response, the
 * application logs and any queued jobs dispatched while handling the request.
 *
 * A client-supplied ID is accepted only when it is a valid UUID, so callers
 * cannot inject arbitrary text into logs. Otherwise a UUIDv7 is generated.
 */
final class AssignCorrelationId
{
    public const string HEADER = 'X-Correlation-ID';

    public const string CONTEXT_KEY = 'correlation_id';

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $this->resolve($request->headers->get(self::HEADER));

        // Context values are written to every log entry and travel with queued jobs.
        Context::add(self::CONTEXT_KEY, $correlationId);

        $response = $next($request);
        $response->headers->set(self::HEADER, $correlationId);

        return $response;
    }

    private function resolve(?string $candidate): string
    {
        if ($candidate !== null && Str::isUuid($candidate)) {
            return strtolower($candidate);
        }

        return (string) Str::uuid7();
    }
}

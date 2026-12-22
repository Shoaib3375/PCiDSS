<?php

declare(strict_types=1);

namespace App\Shared\Http\Exceptions;

use App\Shared\Http\Middleware\AssignCorrelationId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders exceptions raised while handling API requests as the standard error envelope:
 *
 *     {"error": {"code": "...", "message": "...", "details": {...}, "correlation_id": "..."}}
 *
 * Messages are fixed per status code, so internal details such as model class
 * names, SQL or file paths never reach the client. Exception details are added
 * under "details.debug" only when APP_DEBUG is enabled. Exceptions are still
 * reported (logged) by Laravel's exception handler as usual.
 */
final class ApiExceptionRenderer
{
    /**
     * Error codes and client-facing messages for statuses with a dedicated code.
     *
     * @var array<int, array{code: string, message: string}>
     */
    private const array STANDARD_ERRORS = [
        401 => ['code' => 'unauthenticated', 'message' => 'Authentication is required.'],
        403 => ['code' => 'forbidden', 'message' => 'You are not allowed to perform this action.'],
        404 => ['code' => 'not_found', 'message' => 'The requested resource was not found.'],
        405 => ['code' => 'method_not_allowed', 'message' => 'The HTTP method is not allowed for this resource.'],
        422 => ['code' => 'validation_failed', 'message' => 'The given data was invalid.'],
        429 => ['code' => 'too_many_requests', 'message' => 'Too many requests. Try again later.'],
        500 => ['code' => 'server_error', 'message' => 'An unexpected error occurred.'],
    ];

    /**
     * Returns null for requests outside the API, which leaves them to Laravel's default rendering.
     */
    public function __invoke(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api', 'api/*') || $exception instanceof HttpResponseException) {
            return null;
        }

        return match (true) {
            $exception instanceof ValidationException => $this->respond(
                422,
                $exception,
                details: ['fields' => $exception->errors()],
            ),
            $exception instanceof AuthenticationException => $this->respond(401, $exception),
            $exception instanceof HttpExceptionInterface => $this->respond(
                $exception->getStatusCode(),
                $exception,
                headers: $exception->getHeaders(),
            ),
            default => $this->respond(500, $exception),
        };
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, string|list<string>>  $headers
     */
    private function respond(int $status, Throwable $exception, array $details = [], array $headers = []): JsonResponse
    {
        $error = self::STANDARD_ERRORS[$status] ?? [
            'code' => 'http_error',
            'message' => Response::$statusTexts[$status] ?? 'The request could not be completed.',
        ];

        if ((bool) config('app.debug')) {
            $details['debug'] = [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'location' => $exception->getFile().':'.$exception->getLine(),
            ];
        }

        $body = $error;

        if ($details !== []) {
            $body['details'] = $details;
        }

        $correlationId = Context::get(AssignCorrelationId::CONTEXT_KEY);

        if (is_string($correlationId)) {
            $body['correlation_id'] = $correlationId;
        }

        return new JsonResponse(['error' => $body], $status, $headers);
    }
}

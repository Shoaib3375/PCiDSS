<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DefinesApiTestRoutes;
use Tests\TestCase;

final class ApiErrorEnvelopeTest extends TestCase
{
    use DefinesApiTestRoutes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defineApiTestRoutes(function (): void {
            Route::get('ping', fn () => ['data' => 'pong']);
            Route::post('validate', fn (Request $request) => ['data' => $request->validate(['name' => ['required', 'string']])]);
            Route::get('unauthenticated', fn () => throw new AuthenticationException);
            Route::get('forbidden', fn () => throw new AuthorizationException('Policy detail that must not leak.'));
            Route::get('conflict', fn () => abort(409, 'Internal conflict detail.'));
        });
    }

    #[Test]
    public function unknown_api_routes_return_a_not_found_envelope(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist');

        $response->assertNotFound()->assertExactJson([
            'error' => [
                'code' => 'not_found',
                'message' => 'The requested resource was not found.',
                'correlation_id' => $response->headers->get('X-Correlation-ID'),
            ],
        ]);
    }

    #[Test]
    public function validation_errors_list_the_invalid_fields(): void
    {
        $this->postJson('/api/v1/_test/validate', [])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.message', 'The given data was invalid.')
            ->assertJsonStructure(['error' => ['details' => ['fields' => ['name']]]]);
    }

    #[Test]
    public function unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/v1/_test/unauthenticated')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    #[Test]
    public function authorization_failures_return_403_with_a_fixed_message(): void
    {
        $response = $this->getJson('/api/v1/_test/forbidden');

        $response->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden')
            ->assertJsonPath('error.message', 'You are not allowed to perform this action.');
        self::assertStringNotContainsString('Policy detail', (string) $response->getContent());
    }

    #[Test]
    public function unsupported_methods_return_405_with_the_allow_header(): void
    {
        $response = $this->postJson('/api/v1/health');

        $response->assertMethodNotAllowed()->assertJsonPath('error.code', 'method_not_allowed');
        self::assertStringContainsString('GET', (string) $response->headers->get('Allow'));
    }

    #[Test]
    public function other_http_errors_use_the_generic_code_and_status_text(): void
    {
        $this->getJson('/api/v1/_test/conflict')
            ->assertConflict()
            ->assertJsonPath('error.code', 'http_error')
            ->assertJsonPath('error.message', 'Conflict');
    }

    #[Test]
    public function rate_limited_requests_return_429_with_retry_after(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(1)->by('ip:'.$request->ip()));

        $this->getJson('/api/v1/_test/ping')->assertOk();

        $this->getJson('/api/v1/_test/ping')
            ->assertTooManyRequests()
            ->assertJsonPath('error.code', 'too_many_requests')
            ->assertHeader('Retry-After');
    }
}

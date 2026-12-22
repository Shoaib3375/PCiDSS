<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Modules\Platform\Application\Queries\CheckSystemHealth;
use App\Modules\Platform\Domain\Health\HealthCheck;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use RuntimeException;
use Tests\Support\FakeHealthCheck;
use Tests\TestCase;

final class HealthEndpointTest extends TestCase
{
    #[Test]
    public function it_returns_200_when_every_dependency_passes(): void
    {
        $this->useHealthChecks(FakeHealthCheck::passing('database'), FakeHealthCheck::passing('redis'));

        $response = $this->getJson('/api/v1/health');

        $response->assertOk()->assertExactJson([
            'data' => ['status' => 'pass', 'checks' => ['database' => 'pass', 'redis' => 'pass']],
        ]);
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    #[Test]
    public function it_returns_503_without_failure_details_when_a_dependency_fails(): void
    {
        $this->useHealthChecks(
            FakeHealthCheck::passing('database'),
            FakeHealthCheck::failing('redis', 'connection refused by 10.0.0.5:6379'),
        );

        $response = $this->getJson('/api/v1/health');

        $response->assertServiceUnavailable()->assertExactJson([
            'data' => ['status' => 'fail', 'checks' => ['database' => 'pass', 'redis' => 'fail']],
        ]);
        self::assertStringNotContainsString('10.0.0.5', (string) $response->getContent());
    }

    #[Test]
    public function it_is_registered_under_the_versioned_api_name(): void
    {
        self::assertSame(url('/api/v1/health'), route('api.v1.platform.health'));
    }

    #[Test]
    public function it_still_reports_when_the_rate_limiter_backend_is_down(): void
    {
        // The api limiter keeps its counters in Redis. If the health route were
        // throttled, a Redis outage would surface as a 500 instead of a 503.
        RateLimiter::for('api', fn (): never => throw new RuntimeException('Rate limiter store unavailable.'));
        $this->useHealthChecks(FakeHealthCheck::passing('database'), FakeHealthCheck::failing('redis'));

        $this->getJson('/api/v1/health')
            ->assertServiceUnavailable()
            ->assertJsonPath('data.checks.redis', 'fail');
    }

    private function useHealthChecks(HealthCheck ...$checks): void
    {
        $this->app->instance(CheckSystemHealth::class, new CheckSystemHealth($checks, new NullLogger));
    }
}

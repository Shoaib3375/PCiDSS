<?php

declare(strict_types=1);

namespace Tests\Integration\Platform;

use App\Modules\Platform\Infrastructure\Health\DatabaseHealthCheck;
use App\Modules\Platform\Infrastructure\Health\RedisHealthCheck;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Runs the real health checks against the PostgreSQL and Redis services
 * provided by Docker Compose or the CI service containers.
 */
final class InfrastructureHealthChecksTest extends TestCase
{
    #[Test]
    public function the_database_check_passes_against_postgresql(): void
    {
        $this->app->make(DatabaseHealthCheck::class)->check();

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function the_redis_check_passes_against_redis(): void
    {
        $this->app->make(RedisHealthCheck::class)->check();

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function the_health_endpoint_reports_every_dependency_as_passing(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['data' => ['status' => 'pass', 'checks' => ['database' => 'pass', 'redis' => 'pass']]]);
    }
}

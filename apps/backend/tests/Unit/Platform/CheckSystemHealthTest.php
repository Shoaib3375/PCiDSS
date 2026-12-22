<?php

declare(strict_types=1);

namespace Tests\Unit\Platform;

use App\Modules\Platform\Application\Queries\CheckSystemHealth;
use App\Modules\Platform\Domain\Health\HealthStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Stringable;
use Tests\Support\FakeHealthCheck;

final class CheckSystemHealthTest extends TestCase
{
    #[Test]
    public function it_reports_every_check_and_logs_failures(): void
    {
        $logger = new class extends AbstractLogger
        {
            /** @var list<array{level: mixed, message: string|Stringable, context: array<mixed>}> */
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = ['level' => $level, 'message' => $message, 'context' => $context];
            }
        };

        $checkSystemHealth = new CheckSystemHealth(
            [FakeHealthCheck::passing('database'), FakeHealthCheck::failing('redis', 'Connection refused')],
            $logger,
        );

        $health = $checkSystemHealth();

        self::assertSame(['database' => HealthStatus::Pass, 'redis' => HealthStatus::Fail], $health->checks);
        self::assertFalse($health->isHealthy());

        self::assertCount(1, $logger->records);
        self::assertSame('warning', $logger->records[0]['level']);
        self::assertSame('redis', $logger->records[0]['context']['check']);
        self::assertSame('Connection refused', $logger->records[0]['context']['message']);
    }
}

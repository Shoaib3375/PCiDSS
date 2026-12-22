<?php

declare(strict_types=1);

namespace Tests\Unit\Platform;

use App\Modules\Platform\Domain\Health\HealthStatus;
use App\Modules\Platform\Domain\Health\SystemHealth;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SystemHealthTest extends TestCase
{
    #[Test]
    public function it_passes_when_every_check_passes(): void
    {
        $health = new SystemHealth(['database' => HealthStatus::Pass, 'redis' => HealthStatus::Pass]);

        self::assertTrue($health->isHealthy());
        self::assertSame(
            ['status' => 'pass', 'checks' => ['database' => 'pass', 'redis' => 'pass']],
            $health->toArray(),
        );
    }

    #[Test]
    public function it_fails_when_any_check_fails(): void
    {
        $health = new SystemHealth(['database' => HealthStatus::Pass, 'redis' => HealthStatus::Fail]);

        self::assertFalse($health->isHealthy());
        self::assertSame(HealthStatus::Fail, $health->status());
        self::assertSame('fail', $health->toArray()['status']);
    }
}

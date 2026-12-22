<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Health;

use App\Modules\Platform\Domain\Health\HealthCheck;
use Illuminate\Contracts\Redis\Factory as RedisFactory;

/**
 * Verifies that the default Redis connection (queues, cache) responds.
 */
final readonly class RedisHealthCheck implements HealthCheck
{
    public function __construct(private RedisFactory $redis) {}

    public function name(): string
    {
        return 'redis';
    }

    public function check(): void
    {
        $this->redis->connection()->command('ping');
    }
}

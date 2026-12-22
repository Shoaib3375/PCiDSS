<?php

declare(strict_types=1);

namespace App\Modules\Platform\Application\Queries;

use App\Modules\Platform\Domain\Health\HealthCheck;
use App\Modules\Platform\Domain\Health\HealthStatus;
use App\Modules\Platform\Domain\Health\SystemHealth;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs every registered health check and aggregates the results.
 */
final readonly class CheckSystemHealth
{
    /**
     * @param  iterable<HealthCheck>  $checks
     */
    public function __construct(
        private iterable $checks,
        private LoggerInterface $logger,
    ) {}

    public function __invoke(): SystemHealth
    {
        $results = [];

        foreach ($this->checks as $check) {
            $results[$check->name()] = $this->run($check);
        }

        return new SystemHealth($results);
    }

    private function run(HealthCheck $check): HealthStatus
    {
        try {
            $check->check();

            return HealthStatus::Pass;
        } catch (Throwable $exception) {
            // Details stay in the logs; clients only see "fail".
            $this->logger->warning('Health check failed.', [
                'check' => $check->name(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return HealthStatus::Fail;
        }
    }
}

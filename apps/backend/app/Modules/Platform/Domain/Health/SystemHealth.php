<?php

declare(strict_types=1);

namespace App\Modules\Platform\Domain\Health;

/**
 * The result of running every registered health check.
 */
final readonly class SystemHealth
{
    /**
     * @param  array<string, HealthStatus>  $checks  status per check name
     */
    public function __construct(public array $checks) {}

    public function status(): HealthStatus
    {
        return in_array(HealthStatus::Fail, $this->checks, true) ? HealthStatus::Fail : HealthStatus::Pass;
    }

    public function isHealthy(): bool
    {
        return $this->status() === HealthStatus::Pass;
    }

    /**
     * @return array{status: string, checks: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status()->value,
            'checks' => array_map(static fn (HealthStatus $status): string => $status->value, $this->checks),
        ];
    }
}

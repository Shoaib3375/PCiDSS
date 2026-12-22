<?php

declare(strict_types=1);

namespace App\Modules\Platform\Domain\Health;

use Throwable;

/**
 * A probe for one dependency the API needs in order to serve requests.
 *
 * Implementations are tagged with {@see HealthCheck::TAG} in the container so
 * other modules can contribute checks without changing the Platform module.
 */
interface HealthCheck
{
    public const string TAG = 'platform.health_checks';

    /**
     * Stable identifier reported to clients, for example "database".
     */
    public function name(): string;

    /**
     * Runs the probe.
     *
     * @throws Throwable when the dependency is unavailable
     */
    public function check(): void;
}

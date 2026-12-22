<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Health;

use App\Modules\Platform\Domain\Health\HealthCheck;
use Illuminate\Database\ConnectionResolverInterface;

/**
 * Verifies that the default database connection accepts queries.
 */
final readonly class DatabaseHealthCheck implements HealthCheck
{
    public function __construct(private ConnectionResolverInterface $connections) {}

    public function name(): string
    {
        return 'database';
    }

    public function check(): void
    {
        $this->connections->connection()->select('select 1');
    }
}

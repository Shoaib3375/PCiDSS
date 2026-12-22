<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Platform\Domain\Health\HealthCheck;
use RuntimeException;

/**
 * Health check test double that passes, or fails with the given message.
 */
final readonly class FakeHealthCheck implements HealthCheck
{
    public function __construct(
        private string $name,
        private ?string $failureMessage = null,
    ) {}

    public static function passing(string $name): self
    {
        return new self($name);
    }

    public static function failing(string $name, string $message = 'Dependency unavailable.'): self
    {
        return new self($name, $message);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function check(): void
    {
        if ($this->failureMessage !== null) {
            throw new RuntimeException($this->failureMessage);
        }
    }
}

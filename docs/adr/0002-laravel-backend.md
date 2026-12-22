# ADR-002: Laravel backend

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

The backend needs a REST/JSON API, background queues, scheduled jobs, authentication with MFA, request validation and a test framework, and it has to support a working first release within 30 days.

## Decision

The backend is a Laravel 13 application on PHP 8.4, running on PHP-FPM (`php:8.4-fpm-alpine`) behind nginx. Laravel Queue and the scheduler run background work ([ADR-007](0007-redis-queue-initially.md)). Laravel Sanctum is the planned authentication layer and is installed with the Identity module. Tests use PHPUnit 12, and Pint enforces the code style, including `declare(strict_types=1)`.

## Consequences

- Queues, scheduling, rate limiting, validation and Laravel Context (used to carry correlation IDs into logs and jobs) come with the framework.
- The module layout under `app/Modules` is a project convention on top of Laravel's default structure. Module service providers extend `App\Shared\Infrastructure\Providers\ModuleServiceProvider`, which registers module routes under `/api/v1`.
- Laravel's default tables start in the `public` schema and have to be reworked for the logical schemas and UUIDv7 keys ([DATABASE_ARCHITECTURE.md](../architecture/DATABASE_ARCHITECTURE.md)).
- `work.md` lists PHPUnit or Pest for testing; the backend uses PHPUnit 12.

## Alternatives considered

None are recorded in the architecture plan.

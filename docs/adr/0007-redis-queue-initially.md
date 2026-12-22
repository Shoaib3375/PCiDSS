# ADR-007: Redis queue initially

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

SecureScope needs background processing for domain events, scans, reports and notifications. RabbitMQ is a candidate for later scanner workloads and high-volume events, but `work.md` advises against operating two messaging systems without a clear reason.

## Decision

The first release uses Laravel Queue with Redis 8.6 (`redis:8.6-alpine`, password-protected, reachable only on the `data` network). In development, the `queue-worker` container runs `php artisan queue:listen` on the Redis connection, and the `scheduler` container runs `php artisan schedule:work`. RabbitMQ is deferred ([ADR-014](0014-rabbitmq.md)).

## Consequences

- Redis holds both the cache and the queues.
- Correlation IDs travel with queued jobs through Laravel Context; jobs establish their own tenant context.
- Important events still need the transactional outbox (`work.md` 4.2), so that a committed transaction cannot lose its event, and consumers must be idempotent.
- The `work.md` Compose example shows `queue:work`; development uses `queue:listen`.

## Alternatives considered

- **RabbitMQ from the start:** deferred; one messaging system is enough for the first release.

# ADR-014: RabbitMQ

- **Status:** Deferred
- **Date:** 2026-12-22

## Context

Laravel Queue with Redis handles background work in the first release ([ADR-007](0007-redis-queue-initially.md)). Independent scanner workloads, integrations and high-volume event processing may later need a dedicated message broker.

## Decision

RabbitMQ is deferred. Revisit this decision when one of those workloads justifies a broker; the project does not operate two messaging systems without a clear reason.

## Consequences

- Development and CI run Redis only.
- The target network layout already reserves a place for RabbitMQ on the application network (`work.md` 13.2).
- Consumers are idempotent and important events go through the transactional outbox, which a later broker also needs.
- When adopted, the broker must be authenticated (messaging layer in [SECURITY_ARCHITECTURE.md](../architecture/SECURITY_ARCHITECTURE.md#security-layers)).

## Alternatives considered

- **RabbitMQ alongside Redis from the start:** rejected for the first release.

# ADR-015: Kubernetes

- **Status:** Deferred
- **Date:** 2026-12-22

## Context

Deployment grows in stages (`work.md` 13.3): Docker Compose for local development, a single VPS with external backups for the first alpha, separate app and database hosts for early SaaS, managed PostgreSQL and object storage for growth, isolated customer deployments for enterprise, and orchestration with independent worker pools at larger scale.

## Decision

SecureScope does not use Kubernetes until a stage of growth justifies it. The first release uses Docker Compose. Revisit this decision at the "Larger scale" stage, when orchestration and independent worker pools are needed.

## Consequences

- Components are designed so they can move to managed infrastructure later without rewriting application logic.
- Production hardening of the Compose deployment (health checks, persistent volumes, non-root users, resource limits, network segmentation, secret handling, pinned image versions) is still to do ([docs/deployment](../deployment/README.md)).

## Alternatives considered

- **Kubernetes from the start:** rejected; `work.md` warns against introducing it just to make the architecture look enterprise-ready.

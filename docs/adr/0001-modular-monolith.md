# ADR-001: Modular monolith

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

SecureScope combines compliance management, security assessment and SaaS operations, and all three share one domain model. The first release has a 30-day target, and the codebase must be able to grow into an enterprise SaaS platform without a rewrite.

## Decision

The core business logic is one Laravel application organized as a modular monolith. Each business domain is a module in `apps/backend/app/Modules/<Module>/` with Domain, Application, Infrastructure and Presentation layers. Modules communicate through explicit application contracts or domain events and do not query each other's internal tables. Workloads that need isolation, such as scanner workers and the Go agent, run outside the monolith.

## Consequences

- One deployable application and one database keep development and operations simple for the first release.
- Module boundaries are upheld by the dependency rules in [BACKEND_ARCHITECTURE.md](../architecture/BACKEND_ARCHITECTURE.md) and by code review.
- Because modules stay internally separated, a module can be extracted into a separate service later.
- Today every module directory has a README, and only Platform contains code.

## Alternatives considered

- **Microservices from the start:** rejected. `work.md` advises against starting with microservices and keeps later extraction possible through module boundaries instead.

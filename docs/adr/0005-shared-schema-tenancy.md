# ADR-005: Shared-schema tenancy

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

The Community and Cloud editions run the same application, and the Cloud edition hosts many customer organizations. The first release has a 30-day target, so tenancy has to be simple to operate while keeping each tenant's data apart.

## Decision

Both editions use a shared-schema model with organization-level isolation: all organizations share the same tables, and every tenant-owned table has an `organization_id` column. The organization for a request is resolved on the server from the authenticated user's authorized context; an `organization_id` submitted by the frontend is never trusted. Background jobs establish and validate their tenant context independently.

## Consequences

- Every tenant-owned query must be scoped through tenant-scoped query services ([TENANCY_ARCHITECTURE.md](../architecture/TENANCY_ARCHITECTURE.md)).
- Unique constraints and indexes include the tenant where appropriate.
- A single missed scope could expose data across tenants, so PostgreSQL row-level security is added as defense in depth ([ADR-006](0006-tenant-isolation-with-rls.md)) and cross-tenant tests are required.
- Object storage keys are namespaced by organization.
- Organizations, memberships and RBAC are not implemented yet (days 4-5).

## Alternatives considered

- **Isolated deployments per customer:** kept for the enterprise stage of the deployment plan (`work.md` 13.3) rather than used as the default model.

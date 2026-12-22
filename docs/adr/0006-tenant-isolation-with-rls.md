# ADR-006: Tenant isolation with row-level security

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

Shared-schema tenancy ([ADR-005](0005-shared-schema-tenancy.md)) depends on every query being scoped to the organization; one missed filter would expose another tenant's data. PostgreSQL row-level security (RLS) can enforce the same rule inside the database. RLS never applies to superusers, and it applies to a table's owner only when the table has `FORCE ROW LEVEL SECURITY`. Today the application role (`securescope`, NOSUPERUSER, NOBYPASSRLS) owns its databases and would own the tables its migrations create.

## Decision

Tenant-owned tables get RLS policies keyed on the organization, as defense in depth behind application-level scoping. The design, planned for days 6-7 of the 30-day plan, consists of:

- a migration/owner role that owns the schemas and tables and runs migrations;
- a separate runtime role for the application that owns no tables, so the policies apply to it;
- the logical schemas from [DATABASE_ARCHITECTURE.md](../architecture/DATABASE_ARCHITECTURE.md);
- cross-tenant tests that prove one organization cannot read or change another's rows.

## Consequences

- Application-level scoping stays mandatory; RLS is a backstop, not a replacement.
- Requests and background jobs must give PostgreSQL the active organization before tenant queries run. The mechanism is decided during implementation.
- Migrations and the application use different credentials, which Docker Compose, CI and deployments must provide.
- The `postgres` superuser stays limited to the init script.

## Alternatives considered

- **Application-level scoping only:** rejected; it leaves no database-level control when a query misses its scope.
- **One role with `FORCE ROW LEVEL SECURITY` on every table:** not chosen; a separate runtime role that owns nothing does not depend on every table carrying that flag.

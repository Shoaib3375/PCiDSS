# ADR-004: PostgreSQL

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

SecureScope stores tenant-owned records that need relational integrity, unique constraints that include the tenant, UUID keys, JSONB for variable metadata and row-level security as a second layer of tenant isolation. `work.md` selects PostgreSQL and shows `postgres:16` in an illustrative Compose file.

## Decision

SecureScope uses PostgreSQL 18: `postgres:18-alpine` in development and a PostgreSQL 18 service container in CI. One cluster holds the logical schemas described in [DATABASE_ARCHITECTURE.md](../architecture/DATABASE_ARCHITECTURE.md); they are schemas, not separate databases. Tenant-owned and externally exposed records use UUIDv7 primary keys, which PostgreSQL 18 generates natively with `uuidv7()`. The application connects as a dedicated NOSUPERUSER, NOBYPASSRLS role.

## Consequences

- Version 18 replaces the illustrative version 16 from `work.md`.
- The 18 image stores data in `/var/lib/postgresql/18/docker`, so the Compose volume is mounted at `/var/lib/postgresql` rather than at `/var/lib/postgresql/data` as with earlier images.
- Row-level security is available for [ADR-006](0006-tenant-isolation-with-rls.md).
- Local database tools connect on `127.0.0.1:5434` (`FORWARD_DB_PORT`).

## Alternatives considered

- **PostgreSQL 16, as in the `work.md` Compose example:** not chosen, because it has no native `uuidv7()` function.
- **Separate databases per area:** not chosen; `work.md` groups tables into logical schemas within one cluster.

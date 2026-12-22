# Database

This directory holds database conventions. The design itself (PostgreSQL 18, logical schemas, core tables, roles and the row-level security plan) is in [DATABASE_ARCHITECTURE.md](../architecture/DATABASE_ARCHITECTURE.md), and tenant isolation is in [TENANCY_ARCHITECTURE.md](../architecture/TENANCY_ARCHITECTURE.md). Related decisions: [ADR-004](../adr/0004-postgresql.md), [ADR-005](../adr/0005-shared-schema-tenancy.md) and [ADR-006](../adr/0006-tenant-isolation-with-rls.md).

**Status:** Only Laravel's default migrations exist, in the `public` schema. The conventions below apply from the first domain migration.

## Migration conventions

1. **UUIDv7 keys.** Tenant-owned records and resources exposed outside the backend use UUIDv7 primary keys.
2. **Tenant column.** Every tenant-owned table has a non-null `organization_id` column with a foreign key to `organizations` and an index.
3. **Tenant-aware unique constraints.** A value that must be unique within an organization is unique on `(organization_id, ...)`, not across all tenants.
4. **Foreign keys.** Every relationship has a foreign key, so records cannot be orphaned.
5. **Indexes.** Columns used to filter by organization, workspace, project, status and timestamps are indexed.
6. **Reversible migrations.** Every migration implements a working `down()` method.
7. **Never edit a released migration.** Once a migration has shipped in a release, change the schema with a new migration.
8. **Logical schemas.** Domain tables go in the logical schema for their area (`identity`, `tenancy`, `compliance`, `security`, `evidence`, `governance`, `platform`, `infrastructure`).
9. **Row-level security.** Once RLS is in place (days 6-7), every new tenant-owned table gets an RLS policy keyed on the organization.
10. **Relational first.** JSONB is for variable structured metadata only, not a substitute for relational columns.
11. **No file contents.** Store file metadata and hashes in PostgreSQL; contents belong in object storage.
12. **History is kept.** Published framework versions are never modified, and assessment responses keep their history, including reviewer decisions.

## Running migrations

- In Docker Compose, the one-shot `backend-init` service runs `composer install` when `composer.lock` has changed and then applies the migrations.
- Migrations connect as the application role today. After the role split planned for days 6-7, they run as the owner role.
- Tests run against `securescope_testing`. `phpunit.xml` forces that database, and the base `TestCase` refuses to run against a database whose name does not end in `_testing`.
- Destructive commands such as `migrate:fresh` and `db:wipe` are prohibited in production.

## Local access

PostgreSQL is published on `127.0.0.1:5434` (`FORWARD_DB_PORT`) for local database tools. Connect as the application role, not as `postgres`; the superuser is reserved for the init script `infrastructure/postgres/init/01-create-app-role.sh`.

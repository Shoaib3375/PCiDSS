# Database architecture

SecureScope uses one PostgreSQL 18 cluster. All tenants share the same tables (shared-schema tenancy), every tenant-owned row carries its `organization_id`, and tables are grouped by area into logical PostgreSQL schemas such as `compliance` and `security`. The word "schema" therefore has two meanings here: shared-schema tenancy means that tenants share tables, while a logical schema is a PostgreSQL namespace. The application connects as a non-superuser role, and row-level security (RLS) is planned as defense in depth behind application-level scoping. This document covers the version choice, keys, logical schemas, the tenant hierarchy, core tables and rules, database roles and the test database. It condenses section 5 of `work.md`; tenant isolation is described in [TENANCY_ARCHITECTURE.md](TENANCY_ARCHITECTURE.md) and migration conventions in [docs/database](../database/README.md).

**Status:** Implemented: PostgreSQL 18 in Docker Compose and CI, the non-superuser application role, the `securescope` and `securescope_testing` databases, and the test-database guard. Laravel's default tables (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs`, `job_batches`) are in the `public` schema. Planned: the logical schemas, all domain tables, UUIDv7 keys, the owner and runtime role split and RLS (days 6-7); the Identity module replaces the default `users` table design (days 4-5).

## PostgreSQL 18

- Development uses `postgres:18-alpine`, and CI uses a PostgreSQL 18 service container. `work.md` shows `postgres:16` in an illustrative Compose file; version 18 was chosen because it generates UUIDv7 values natively with `uuidv7()` ([ADR-004](../adr/0004-postgresql.md)).
- The 18 image stores data in `/var/lib/postgresql/18/docker`, and the Compose volume is mounted at `/var/lib/postgresql`. Earlier images used `/var/lib/postgresql/data`, so instructions written for them do not apply.
- From the host, PostgreSQL is reachable only on `127.0.0.1:5434` (`FORWARD_DB_PORT`).

## Keys

Externally exposed resources and tenant-owned records use UUID primary keys, specifically UUIDv7, which is time-ordered and which PostgreSQL 18 generates with `uuidv7()`. The Identity module's new `users` table will be the first to follow this rule.

## Logical schemas

These are logical schemas in one database, not separate databases:

| Schema | Tables |
| --- | --- |
| `identity` | users, sessions, mfa_methods, personal_access_tokens |
| `tenancy` | organizations, memberships, workspaces, invitations, projects (see notes) |
| `compliance` | frameworks, framework_versions, requirements, testing_procedures, assessments, assessment_responses, assessment_reviews |
| `security` | assets, asset_scopes, scan_jobs, scan_results, findings, vulnerability_references |
| `evidence` | evidence_items, evidence_versions, evidence_reviews, evidence_mappings |
| `governance` | risks, risk_acceptances, remediation_tasks, remediation_history |
| `platform` | audit_events, notifications, integrations, subscriptions, usage_records |
| `infrastructure` | agent_instances, agent_credentials, agent_heartbeats |

Notes:

- `work.md` 5.1 does not place `projects` in a schema. It is listed under `tenancy` here because the tenant hierarchy and the API (`work.md` 12.2) group projects with workspaces.
- Memberships reference a `role_id`, but `work.md` lists no roles table; roles are designed with RBAC in days 4-5.
- `work.md` does not place Laravel's cache and queue tables (`cache`, `cache_locks`, `jobs`, `failed_jobs`, `job_batches`); they stay in `public` until a decision is recorded.
- Framework text stored in `requirements` and `testing_procedures` must follow the content rules in [docs/compliance](../compliance/README.md).

## Tenant hierarchy

```text
Organization
    |
Workspace
    |
Project
    |
    +-- Assets
    +-- Assessments
    +-- Findings
    +-- Evidence
    +-- Risk & Remediation
```

## Core tables

| Table | Important columns |
| --- | --- |
| organizations | id, name, slug, status |
| memberships | organization_id, user_id, role_id |
| workspaces | id, organization_id, name |
| projects | id, workspace_id, name |
| assets | id, organization_id, project_id, asset_type, identifier |
| frameworks | id, name, publisher |
| framework_versions | id, framework_id, version, effective_date |
| requirements | id, framework_version_id, code, title |
| assessments | id, organization_id, project_id, framework_version_id, status |
| assessment_responses | assessment_id, requirement_id, response, notes |
| evidence_items | id, organization_id, storage_key, hash, classification |
| evidence_mappings | evidence_id, requirement_id, assessment_id |
| scan_jobs | id, organization_id, target_id, status |
| findings | id, organization_id, asset_id, severity, status |
| remediation_tasks | id, finding_id, assigned_to, due_at |
| audit_events | id, organization_id, actor_id, event_type, occurred_at |

The lists show important columns only. Every tenant-owned table carries `organization_id`, including tables where the list omits it (`projects`, `assessment_responses`, `evidence_mappings`, `remediation_tasks`), because query scoping and RLS policies are keyed on the organization. The framework catalog tables (`frameworks`, `framework_versions`, `requirements`) have no tenant column in `work.md`.

## Rules

- Unique constraints include the tenant context where appropriate.
- Foreign keys prevent orphaned records.
- Index organization, workspace, project, status and timestamp columns.
- Use JSONB only for variable structured metadata, not as a substitute for relational modeling.
- Partition large audit and event tables when actual volume justifies it.
- Store file metadata in PostgreSQL, not file contents.
- Keep historical framework versions immutable.
- Keep assessment response history, including reviewer decisions.

## Roles and access

| Role | Used by | Properties |
| --- | --- | --- |
| `postgres` (superuser) | Only `infrastructure/postgres/init/01-create-app-role.sh`, which CI also runs | Never used by the application |
| `securescope` (default name) | The application, its migrations and its tests today | NOSUPERUSER, NOBYPASSRLS; owns the `securescope` and `securescope_testing` databases |
| Owner role (planned) | Migrations | Owns the schemas and tables |
| Runtime role (planned) | The application at runtime | Owns no tables, so RLS policies apply to it |

CONNECT on both databases is revoked from PUBLIC, so other roles need an explicit grant to connect.

Superusers always bypass RLS, and a table owner bypasses it unless the table has `FORCE ROW LEVEL SECURITY`. Because the `securescope` role would own every table its migrations create, RLS policies would not restrict it. The design for days 6-7 therefore adds separate owner and runtime roles, creates the logical schemas above, puts RLS policies keyed on the organization on tenant-owned tables, and adds cross-tenant tests ([ADR-006](../adr/0006-tenant-isolation-with-rls.md)). Other planned database controls (`work.md` 15.1) are encryption and backups.

## Test database

Tests run against `securescope_testing`. `phpunit.xml` forces that database, and the base `TestCase` refuses to run against any database whose name does not end in `_testing`, so a test run cannot wipe the development database.

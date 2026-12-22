# Tenancy architecture

SecureScope is multi-tenant. The Community and Cloud editions both use a shared-schema model with organization-level isolation: all organizations share the same tables, and every tenant-owned row carries its `organization_id`. Isolation is layered. The server resolves the active organization from the authenticated user's memberships, tenant-scoped query services filter every query on it, and PostgreSQL row-level security (RLS) backs this up inside the database. Both editions run the same application and differ only in deployment configuration and entitlements. This document condenses sections 5.4 and 10 of `work.md`.

**Status:** Not implemented. Organizations, memberships and RBAC are planned for days 4-5 of the 30-day plan, and database isolation with RLS and cross-tenant tests for days 6-7. The database is prepared: the application connects as a NOSUPERUSER, NOBYPASSRLS role. Billing and the Cloud control plane are not release blockers for v0.1.0-alpha.

## Tenant hierarchy

Organizations contain workspaces, workspaces contain projects, and projects contain assets, assessments, findings, evidence, and risk and remediation records. The tables are listed in [DATABASE_ARCHITECTURE.md](DATABASE_ARCHITECTURE.md).

## Isolation layers

| # | Layer | What it does |
| --- | --- | --- |
| 1 | Organization context middleware | Resolves the active organization for each request from the authenticated user's authorized context |
| 2 | Membership verification | Rejects requests for an organization the user does not belong to |
| 3 | Tenant-scoped query services | Filter every tenant-owned query on the resolved organization |
| 4 | PostgreSQL RLS | Defense in depth if a query misses its scope |
| 5 | Tenant-aware background job context | Jobs establish and validate their tenant context independently |
| 6 | Storage namespace isolation | Object keys under `organizations/{organization_uuid}/` |
| 7 | Cross-tenant integration tests | Prove that one organization cannot reach another's records |

A scoped query:

```sql
SELECT *
FROM security.findings
WHERE organization_id = :authenticated_organization_id;
```

Planned request path:

```text
Authenticated request
        |
        v
Organization context middleware    organization resolved on the server
        |
        v
Membership verification
        |
        v
Authorization policy               RBAC and resource-level policies
        |
        v
Tenant-scoped query service        WHERE organization_id = :authenticated_organization_id
        |
        v
PostgreSQL RLS                     defense in depth
```

## Rules

- Never trust an `organization_id` submitted by the frontend. Resolve it from the authenticated user's authorized context.
- Background jobs establish and validate their tenant context independently.
- Switching organizations never bypasses membership checks.
- Unique constraints include the tenant context where appropriate.
- A feature entitlement is never a substitute for security authorization. A higher subscription never grants access to another tenant's resources.

## RLS and database roles

Superusers bypass RLS, and a table owner bypasses it unless the table has `FORCE ROW LEVEL SECURITY`. The current application role (`securescope`) owns its databases and would own the tables its migrations create, so policies would not restrict it. The days 6-7 design therefore uses:

- an owner role that runs migrations and owns the schemas and tables, and
- a separate runtime role for the application, which owns no tables and is subject to RLS policies keyed on the organization.

Cross-tenant tests in `apps/backend/tests/Security` will run against this setup. Details: [DATABASE_ARCHITECTURE.md](DATABASE_ARCHITECTURE.md#roles-and-access) and [ADR-006](../adr/0006-tenant-isolation-with-rls.md).

## Open points

`work.md` leaves these to the tenancy work in days 4-7:

- How a client selects the active organization for routes that have no organization in the path, such as `/assessments` or `/findings`. Whatever the mechanism, the server verifies membership on every request.
- How the application passes the active organization to PostgreSQL for RLS policies, for both requests and background jobs.
- The roles table and permission model behind `memberships.role_id`.

## Editions

SecureScope is one product, not two: a shared Apache 2.0 application with different deployment configuration and entitlements per edition.

| Community Edition | Cloud Edition |
| --- | --- |
| Docker installation | Managed hosting |
| Local configuration | Tenant provisioning |
| Self-managed database | Subscription billing |
| Self-managed storage | Managed backups |
| Local users and organizations | Cloud notifications |
| Open integrations | Usage metering |

Both editions share the business logic and the shared-schema tenancy model. Isolated customer deployments are a later, enterprise stage ([docs/deployment](../deployment/README.md)).

## SaaS control plane (deferred)

```text
                 SECURESCOPE CLOUD
                         |
                 SaaS Control Plane
                         |
        +----------------+----------------+
        |                |                |
     Tenant           Billing          Provisioning
     Registry         Service          Service
        |                |                |
        +----------------+----------------+
                         |
                 Tenant Application
                         |
                 Organization Context
                         |
                 SecureScope Core
```

The control plane will handle cloud customer registration, tenant provisioning, subscription management, plan entitlements, usage tracking, tenant suspension and reactivation, cloud resource provisioning and cloud support operations. The first month has no separate control-plane application: these responsibilities stay in the Laravel application with clear internal boundaries ([ADR-013](../adr/0013-cloud-control-plane.md)).

## Entitlements

Plans grant feature entitlements, and code checks an entitlement instead of scattering subscription conditions. Example:

```text
Plan: Community
    compliance.assessments = enabled
    evidence.storage_limit = configured
    security.scans = limited
    cloud.backups = disabled

Plan: Professional
    compliance.assessments = enabled
    evidence.storage_limit = higher
    security.scans = enabled
    cloud.backups = enabled
    team.collaboration = enabled
```

Entitlements decide which features a tenant may use. Authorization decides who may access which resources, and an entitlement never overrides it.

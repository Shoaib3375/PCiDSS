# Tenancy module

- **Responsibility:** organizations, workspaces, projects, memberships and invitations; resolving the organization context for every request and background job.
- **Status:** planned for days 4-7. No code yet.
- **Planned data:** `tenancy` schema: `organizations`, `memberships`, `workspaces`, `invitations`, `projects`.

## Rules

- Never trust an `organization_id` sent by the client. Resolve it from the authenticated user's memberships.
- Background jobs establish and validate their tenant context themselves.
- PostgreSQL Row-Level Security is defense in depth, not a replacement for scoped queries.
- Every tenant-owned feature ships with a cross-tenant access test in `tests/Security`.

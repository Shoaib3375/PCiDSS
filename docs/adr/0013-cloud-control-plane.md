# ADR-013: Cloud control plane

- **Status:** Deferred
- **Date:** 2026-12-22

## Context

The Cloud edition will need a control plane for cloud customer registration, tenant provisioning, subscription management, plan entitlements, usage tracking, tenant suspension and reactivation, cloud resource provisioning and cloud support operations.

## Decision

A separate control-plane application is deferred. Until then, these responsibilities stay in the Laravel application with clear internal boundaries. Revisit this decision when managed cloud tenant provisioning is scheduled (v0.6.0 in the proposed milestones in `work.md` section 21).

Target shape (`work.md` 10.2):

```text
SecureScope Cloud
  └── SaaS control plane: tenant registry, billing service, provisioning service
        └── tenant application -> organization context -> SecureScope Core
```

## Consequences

- Billing and the control plane are not release blockers for v0.1.0-alpha.
- Entitlements are modeled as features and never replace authorization ([TENANCY_ARCHITECTURE.md](../architecture/TENANCY_ARCHITECTURE.md#entitlements)).
- Tenant registry, billing and provisioning code stays behind module boundaries so it can move to a control plane later.

## Alternatives considered

- **Building a separate control plane in the first month:** rejected; `work.md` keeps these modules inside the Laravel application for now.

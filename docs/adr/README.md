# Architecture decision records

An architecture decision record (ADR) documents one significant technical decision: its context, the decision itself, its consequences and the alternatives considered. SecureScope records decisions as ADRs so that the architecture changes on purpose, through review, instead of drifting. The initial records below come from the ADR register in the architecture plan (`work.md` section 18) and are dated 2026-12-22.

## Status values

| Status | Meaning |
| --- | --- |
| Proposed | Planned or under discussion; not yet accepted |
| Accepted | In effect; new work follows it |
| Deferred | Postponed on purpose; the record says when to revisit it |
| Superseded | Replaced by a later ADR, which it names |

The `work.md` register uses other words. Here, Adopt becomes Accepted, Proposed and Planned become Proposed, and Later becomes Deferred.

## Adding an ADR

1. Copy [0000-template.md](0000-template.md) to `NNNN-short-title.md`, using the next free number (currently `0016`) and a short, lowercase, hyphenated title.
2. Fill in every section, with the status Proposed and the current date.
3. Add the ADR to the register below.
4. Open a pull request. The discussion happens there.

To change an accepted decision, write a new ADR and set the old one's status to "Superseded by ADR-NNN". Accepted ADRs are not rewritten apart from status changes and small corrections.

File names use a four-digit number (`0001-modular-monolith.md`); titles and the register keep the three-digit identifiers from `work.md` (`ADR-001`).

## Register

| ADR | Decision | Status |
| --- | --- | --- |
| [ADR-001](0001-modular-monolith.md) | Modular monolith | Accepted |
| [ADR-002](0002-laravel-backend.md) | Laravel backend | Accepted |
| [ADR-003](0003-vue-typescript-frontend.md) | Vue 3 + TypeScript | Accepted |
| [ADR-004](0004-postgresql.md) | PostgreSQL (version 18) | Accepted |
| [ADR-005](0005-shared-schema-tenancy.md) | Shared-schema tenancy | Accepted |
| [ADR-006](0006-tenant-isolation-with-rls.md) | Tenant isolation with RLS | Accepted |
| [ADR-007](0007-redis-queue-initially.md) | Redis queue initially | Accepted |
| [ADR-008](0008-go-scanner-agent.md) | Go scanner agent | Proposed |
| [ADR-009](0009-s3-compatible-evidence-storage.md) | S3-compatible evidence storage | Accepted |
| [ADR-010](0010-versioned-compliance-frameworks.md) | Versioned compliance frameworks | Accepted |
| [ADR-011](0011-isolated-scanner-execution.md) | Isolated scanner execution | Accepted |
| [ADR-012](0012-apache-2-license.md) | Apache 2.0 | Proposed |
| [ADR-013](0013-cloud-control-plane.md) | Cloud control plane | Deferred |
| [ADR-014](0014-rabbitmq.md) | RabbitMQ | Deferred |
| [ADR-015](0015-kubernetes.md) | Kubernetes | Deferred |

ADR-009 has an open point: the local S3-compatible store for development is chosen at the evidence milestone. ADR-012 stays Proposed, as in `work.md`, although the project already uses the Apache License 2.0.

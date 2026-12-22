# SecureScope Roadmap

The first month builds a real, working product without giving up the architecture needed to grow into an enterprise SaaS platform. It implements only the first production-shaped slice of [ARCHITECTURE.md](ARCHITECTURE.md). The launch target is **v0.1.0-alpha**.

## Status

Days 1–3 (the running foundation) are in place: the monorepo, the Docker Compose development environment, the Laravel backend with module skeletons and a health check, the Vue frontend with a status dashboard, the Go agent skeleton, and CI. Work from day 4 onward has not started. [WORKS.md](WORKS.md#conventions-already-in-place) describes what exists today.

## 30-day plan

| Days | Engineering focus | Deliverable |
| --- | --- | --- |
| 1–3 | Repository, Docker, backend, frontend | Running foundation |
| 4–5 | Authentication, organizations, RBAC | Identity and tenancy |
| 6–7 | Database isolation, tests | Secure tenant foundation |
| 8–10 | Framework data model and catalog | PCI framework engine |
| 11–12 | Assessment workflows | Assessment management |
| 13–14 | Evidence and dashboard | Compliance MVP |
| 15–16 | Asset inventory and scope | Asset management |
| 17–18 | TLS and HTTP checks | Basic security scanner |
| 19–20 | Trivy and result normalization | Vulnerability integration |
| 21 | Findings and remediation | Security management |
| 22–23 | Audit trail and reports | Governance workflows |
| 24–25 | Tenant and scanner security tests | Security hardening |
| 26–27 | Documentation and API specs | Open-source readiness |
| 28 | Production-like Docker deployment | Deployment package |
| 29 | Demo and release preparation | Launch materials |
| 30 | GitHub release and public announcement | v0.1.0-alpha |

Work deferred from the foundation to a specific milestone:

| Item | Milestone |
| --- | --- |
| Laravel Sanctum and authentication | Days 4–5 |
| Migration-owner and runtime database roles, logical PostgreSQL schemas, Row-Level Security policies | Days 6–7 |
| Choice of the local S3-compatible store (MinIO community images are no longer published; see [ARCHITECTURE.md](ARCHITECTURE.md#technology)) | Days 13–14 |
| Scanner worker in Docker Compose, with the [scanning safety rules](WORKS.md#security-assessment-and-scanning) | Days 17–20 |
| Production images and deployment | Day 28 |

## Launch acceptance criteria

Community Edition release readiness checklist for v0.1.0-alpha:

- [ ] One-command Docker Compose setup with documented configuration
- [ ] User registration and organization management
- [ ] Secure multi-tenant authorization
- [ ] PCI DSS 4.0.1 framework catalog using permitted content
- [ ] Assessment creation and requirement responses
- [ ] Evidence upload and review
- [ ] Compliance progress and gap analysis
- [ ] Authorized asset registration
- [ ] Working TLS and HTTP security checks
- [ ] Trivy integration
- [ ] Findings and remediation workflows
- [ ] Audit history
- [ ] API documentation
- [ ] Automated CI tests
- [ ] Apache 2.0 license and contributor documentation

## Not release blockers

These are not required for v0.1.0-alpha:

- The Go agent (it stays an optional prototype)
- Full continuous monitoring
- Billing
- Advanced enterprise SSO
- RabbitMQ
- Kubernetes

## Proposed milestones after launch

These are proposed milestones, not commitments to a fixed release schedule.

| Version | Planned capabilities |
| --- | --- |
| v0.1.0 | Compliance and basic security assessment (the 30-day scope, first released as v0.1.0-alpha) |
| v0.2.0 | Improved scanning and vulnerability intelligence |
| v0.3.0 | Go agent and continuous monitoring |
| v0.4.0 | Advanced risk and evidence workflows |
| v0.5.0 | ASV integrations and enterprise integrations |
| v0.6.0 | Managed cloud tenant provisioning |
| v1.0.0 | Production-grade SaaS release |

## Deployment evolution

| Stage | Infrastructure |
| --- | --- |
| Local development | Docker Compose |
| First alpha | Single VPS with external backups |
| Early SaaS | Separate application and database hosts |
| Growth | Managed PostgreSQL and object storage |
| Enterprise | Isolated customer deployments |
| Larger scale | Orchestration and independent worker pools |

RabbitMQ, a separate cloud control plane and Kubernetes wait until there is a clear need. Kubernetes is not adopted just to make the architecture look enterprise-ready. The [ADR register](docs/adr/README.md) tracks these decisions.

Effort follows the [engineering priorities](MISSION.md#engineering-priorities) in MISSION.md.

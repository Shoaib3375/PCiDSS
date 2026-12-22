# WORKS: Implementation Rules

Rules for AI coding agents and human contributors who change SecureScope. Read this file before writing code. [MISSION.md](MISSION.md) defines the product and its boundaries, [ARCHITECTURE.md](ARCHITECTURE.md) gives the system overview, and `docs/architecture/` holds the detailed design.

## Ground rules

- Build the documented architecture. Do not invent new architecture inside a module. If a task needs a decision that is not documented, propose an ADR in [docs/adr/](docs/adr/README.md) with the change.
- Follow the [implementation order](#implementation-order). Do not start a later milestone's features before the work they depend on exists.
- Keep each module proportional to its complexity; not every module needs every layer.
- If a task conflicts with these rules, stop and raise the conflict in the issue or pull request instead of working around it.
- Check every change against the [Definition of Done](#definition-of-done).

## Repository map

| Path | Contents |
| --- | --- |
| `apps/backend/app/Modules/<Module>/` | One backend module, with its `README.md` |
| `apps/backend/app/Shared/` | Shared kernel, including the base `ModuleServiceProvider` |
| `apps/backend/bootstrap/providers.php` | Module service provider registration |
| `apps/backend/database/` | Migrations, factories and seeders |
| `apps/backend/tests/` | Backend test suites (see [Testing](#testing)) |
| `apps/frontend/src/app/` | Router, layouts and navigation |
| `apps/frontend/src/modules/<module>/` | One frontend product area |
| `apps/frontend/src/components/ui/` | Shared UI components |
| `apps/frontend/src/services/api/` | API client |
| `apps/frontend/src/types/` | Shared TypeScript types |
| `services/scanner-agent/` | Go agent (optional prototype skeleton) |
| `services/scan-worker/`, `services/report-worker/` | Placeholders |
| `packages/api-contracts/openapi.yaml` | OpenAPI contract for `/api/v1` |
| `packages/event-contracts/`, `packages/scanner-contracts/` | Placeholders |
| `infrastructure/` | nginx configuration, PostgreSQL init script, placeholder directories |
| `docs/` | `architecture`, `adr`, `api`, `database`, `security`, `compliance`, `deployment` |
| `scripts/` | First-time setup scripts |
| `.github/` | CI workflow and Dependabot configuration |

## Backend modules

| Module | Main responsibility |
| --- | --- |
| Identity | Users, login, MFA, sessions |
| Tenancy | Organizations, workspaces, membership |
| Platform | SaaS administration and configuration |
| Framework | PCI DSS versions and requirements |
| Compliance | Assessments and responses |
| Assessment | Assessment workflows and reviews |
| Assets | Asset inventory and ownership |
| Scanning | Scan orchestration and execution |
| Findings | Technical security observations |
| Evidence | Documents and evidence lifecycle |
| Risk | Risk analysis and acceptance |
| Remediation | Tasks and resolution verification |
| Audit | Security and business audit events |
| Reporting | Compliance and technical reports |
| Billing | Plans, subscriptions and usage |
| Integration | External providers and APIs |

This table decides module ownership. The architecture plan also uses "Assessment Engine" for technical checks and places scanning under "Assessment" in its module map. In code, technical checks and observations belong to Scanning and Findings, and the Assessment module owns compliance assessment workflows and reviews. Write "compliance assessment" or "security assessment" wherever the meaning could be unclear.

## Module contract

```text
app/Modules/<Module>/
├── README.md        Responsibility, public contracts, events
├── Domain/          Models, Events, Enums, Exceptions, Services
├── Application/     Actions, DTOs, Queries, Handlers
├── Infrastructure/  Persistence, Integrations, Providers
└── Presentation/    Http/Controllers, Http/Requests, Http/Resources, Policies
```

- Create only the folders a module needs.
- Tests go in the suite folders under `apps/backend/tests/`, not in a module `Tests/` folder. The plan's module contract shows one; the project uses the suite layout from the plan's testing section instead.

Dependency rules:

1. Domain logic must not depend on HTTP controllers.
2. Modules communicate through explicit application contracts or domain events.
3. A module must not query another module's internal tables arbitrarily.
4. Tenant authorization is enforced in application services and at data-access boundaries.
5. External scanning tools are never invoked directly from HTTP controllers.
6. Critical business events are persisted reliably.

## Domain events and outbox

- Connect workflows across modules with domain events. For example, `AssessmentSubmitted` feeds the assessment review queue, an audit event and notifications; `ScanCompleted` feeds the finding processor, the compliance evidence mapper, the risk engine and an audit event.
- Important events use a transactional outbox: save the business record and the outbox event in one database transaction, then let an outbox publisher send committed events to the queue. This prevents lost events when the transaction commits but publishing fails.
- Consumers are idempotent. A retried or duplicated message must not create duplicate records, such as duplicate findings.
- Laravel Queue on Redis is the only messaging system for now. RabbitMQ comes later, and only with a clear reason such as independent scanner workloads, integrations or high-volume event processing.

## Database rules

- PostgreSQL is the primary database. Use UUID primary keys for externally exposed resources and tenant-owned records, preferably UUIDv7 (PostgreSQL 18 has native `uuidv7()`).
- Tables are grouped into logical schemas in one cluster: `identity`, `tenancy`, `compliance`, `security`, `evidence`, `governance`, `platform` and `infrastructure`. These schemas, the Row-Level Security policies and the split between a migration-owner role and a runtime role are scheduled for days 6–7. Details: [DATABASE_ARCHITECTURE.md](docs/architecture/DATABASE_ARCHITECTURE.md).
- Unique constraints include the tenant context where appropriate.
- Foreign keys prevent orphaned records.
- Index organization, workspace, project, status and timestamp columns.
- Use JSONB only for variable structured metadata, never as a substitute for relational modeling.
- Store file metadata in PostgreSQL and file contents in object storage.
- Historical framework versions are immutable. Assessment response history, including reviewer decisions, is kept.
- Partition large audit and event tables only when actual volume justifies it.
- The application connects as a dedicated non-superuser role (default `securescope`). Superusers bypass Row-Level Security, so the application must never connect as one. The `postgres` superuser is used only by `infrastructure/postgres/init/01-create-app-role.sh`.

## Tenant isolation

Community and Cloud both use a shared-schema model with organization-level isolation. The tenant hierarchy is Organization → Workspace → Project, and tenant-owned records include assets, assessments, findings, evidence, risks and remediation tasks.

- Scope every query on tenant-owned data to the authenticated organization, for example `WHERE organization_id = :authenticated_organization_id`.
- Never trust an `organization_id` submitted by the client. Resolve it from the authenticated user's authorized context.
- Implement every layer: organization context middleware, membership verification, tenant-scoped query services, PostgreSQL Row-Level Security as defense in depth, tenant-aware background job context, storage namespace isolation, and cross-tenant integration tests.
- Background jobs establish and validate their tenant context independently. A job never assumes the context of the request that queued it.
- Switching organizations always re-checks membership.

Details: [TENANCY_ARCHITECTURE.md](docs/architecture/TENANCY_ARCHITECTURE.md).

## Compliance engine

Framework content:

- The framework engine is generic, not PCI DSS-specific. A framework has versions. Each version has requirements (with requirement statements, testing procedures, applicability notes and customized objectives), assessment methodologies and evidence expectations.
- A framework version preserves its original source and publication metadata. Published versions are immutable, and a framework version never silently changes an existing assessment.
- The initial release implements PCI DSS 4.0.1.
- The model supports the defined and customized approaches, compensating control documentation and targeted risk analysis.
- Never commit copyrighted PCI SSC standard text (requirement wording, testing procedures) to this repository. Use licensed content, customer-provided data, or independently written descriptions and mappings.

Assessments:

- Lifecycle: Draft → Scope Defined → Assessment In Progress → Evidence Collection → Submitted for Review → Reviewer Assessment → Reviewed → Closed. A reviewer can instead return the assessment as Needs Changes, which leads to Reassessment.
- Keep the complete history of decisions. Do not overwrite a decision in place.
- The assessment lifecycle status is separate from each requirement response.
- Each requirement response stores these separately: applicability, response status, assessed approach, supporting evidence, assessor notes, review status, remediation reference, decision timestamp and decision maker.
- Response options are configured per framework, not hardcoded as one universal list of statuses.
- Evidence maps to requirements many-to-many: one item can support several requirements, and a requirement can need several items.

Gap analysis:

- Progress comes from explicit, explainable rules over response counts (in place, not in place, not tested, pending review, not applicable).
- Show at least two separate metrics: assessment completion (how much has been assessed) and control implementation status (how many applicable requirements are assessed as implemented).
- Never present either metric as a PCI DSS certification or a formal compliance percentage without clear qualification, and never merge them into one compliance score.

## Security assessment and scanning

Pipeline: asset registration → ownership and authorization verification → scan scope validation → scan job orchestrator → isolated scanner worker (resource limits, network policy, tool allowlist) → normalized scan results → findings, evidence and remediation.

Safety rules. All of them must be in place before public customers can run scans.

- Scan only customer-authorized assets, and verify domain and IP ownership.
- Block private, loopback, link-local and cloud metadata addresses unless a specifically authorized private-network connector is used.
- Revalidate DNS and resolved IPs at execution time, and protect against DNS rebinding and redirects into prohibited networks.
- Apply concurrency, bandwidth and timeout limits.
- Run scanners as unprivileged users in isolated containers, with unnecessary network access disabled.
- Never expose a generic or arbitrary command execution API.
- Keep a complete scan authorization and execution log.
- Run OWASP ZAP and other active tools only with safe configurations, defined targets and explicit authorization.

Scanners and results:

- MVP scanners: TLS checker (certificates and TLS configuration), HTTP checker (security headers and HTTPS) and Trivy (container and dependency vulnerabilities). OWASP ZAP is limited. Nmap and the Go agent come later.
- One adapter per source (`TrivyAdapter`, `ZAPAdapter`, `TLSAdapter`, `HostAgentAdapter`, `ASVReportAdapter`) converts output into one versioned internal format: `schema_version`, `scan_id`, `asset_id`, `scanner`, `observed_at` and `findings` (`external_id`, `title`, `severity`, `component`, `version`, `recommendation`).
- Keep raw scanner output in restricted storage when it is needed for troubleshooting or evidence.
- Scan results are technical observations. Only the compliance assessment workflow decides whether a requirement is satisfied.

ASV distinction: SecureScope's own scans do not satisfy the external ASV scanning requirement (PCI DSS Requirement 11.3.2) and must never be labeled as ASV scans. Build ASV report ingestion, verification metadata, scheduling and remediation tracking instead.

Details: [SCANNER_ARCHITECTURE.md](docs/architecture/SCANNER_ARCHITECTURE.md).

## Agent safeguards

- The Go agent is an optional, independent component and must never become a remote administration tool. The compliance application must not depend on it.
- It communicates over HTTPS. Mutual TLS can follow for managed agent deployments.
- Lifecycle: Unregistered → Registration Pending → Registered → Active, then Offline or Revoked.
- Required safeguards: unique agent identity, credential rotation, signed and expiring jobs, replay protection, allowlisted checks, agent revocation, a secure update mechanism, no unrestricted shell commands, telemetry size limits and tenant identity verification.

## Evidence and audit

Evidence storage and uploads:

- Store objects in S3-compatible storage under per-organization prefixes: `organizations/{organization_uuid}/` holds `evidence/{evidence_uuid}/`, `reports/`, `scan-results/` and `attachments/`. The top-level prefixes are `quarantine/`, `temporary/` and `system-reports/`.
- Use opaque object keys, never customer-provided filenames.
- Upload workflow: authenticate the uploader; verify organization membership and assessment and project access; validate the file extension and actual content type; enforce size limits; scan for malware; inspect for unexpected sensitive payment data; store the object encrypted; compute its SHA-256 hash; record the metadata; request evidence review.
- Lifecycle: Uploaded → malware and file validation → sensitive data inspection → Pending Review → Approved or Rejected. Approved evidence can later become Expired or Superseded.
- Uploaded files must never execute or render as trusted application content.
- Downloads use short-lived signed URLs, generated only after an authorization check.
- A SHA-256 hash supports integrity checks. It does not prove that the evidence is authentic.

Audit:

- Audit events are append-only from the application's point of view. Ordinary application APIs cannot overwrite or delete them.
- An event records `event_id`, `organization_id`, `actor_id`, `action` (such as `evidence.approved`), `resource_type`, `resource_id`, `occurred_at`, `correlation_id` and `metadata`.
- Required controls: restricted database write permissions, separate permissions for audit storage, tamper-evident hash chaining or periodic signed checkpoints, audit exports, administrative action tracking, retention policies and access monitoring.
- Never put passwords, tokens, cardholder data or sensitive file contents in audit metadata.

## Entitlements are not authorization

- Community and Cloud are one application with different deployment configuration and entitlements, not two products.
- Gate plan features with named entitlements (for example `compliance.assessments`, `security.scans`, `evidence.storage_limit`, `cloud.backups`, `team.collaboration`) instead of scattered subscription checks.
- An entitlement never replaces an authorization check. A higher plan never grants access to another tenant's resources.
- Billing and control-plane features stay in the Laravel application behind clear module boundaries. A separate control-plane application comes later.

## API standards

- REST/JSON under the versioned base path `/api/v1`. Document every endpoint in `packages/api-contracts/openapi.yaml`.
- Every endpoint uses consistent response envelopes, HTTP status conventions, request validation, authorization policies, rate limiting and correlation IDs. Collections support pagination, filtering and sorting. Important write operations are idempotent.
- State-changing operations record the actor, organization, resource and decision history.
- Planned endpoint groups: `/auth`, `/organizations`, `/workspaces`, `/projects`, `/frameworks`, `/requirements`, `/assessments`, `/evidence`, `/assets`, `/scan-authorizations`, `/scans`, `/findings`, `/remediation`, `/reports` and `/audit-events`.

Response conventions, already implemented:

```text
Success: {"data": ..., "meta": {...}}
Error:   {"error": {"code": "...", "message": "...", "details": {...}, "correlation_id": "..."}}
```

- `meta` and `details` are optional. Validation errors use the code `validation_failed` and list field errors in `details.fields`.
- Error codes: `validation_failed`, `unauthenticated`, `forbidden`, `not_found`, `method_not_allowed`, `too_many_requests`, `http_error`, `server_error`.
- Every response has an `X-Correlation-ID` header. A client-supplied value is accepted only if it is a valid UUID; otherwise the server generates a UUIDv7. The ID is added to Laravel Context, so it appears in logs and propagates to queued jobs.
- 5xx responses never expose exception messages or stack traces unless `APP_DEBUG=true`.
- The named rate limiter `api` allows 120 requests per minute per user or IP address. `GET /api/v1/health` is exempt: the limiter stores its counters in Redis, and the health check must report a Redis outage as 503.
- CORS is closed by default (`CORS_ALLOWED_ORIGINS` is empty) because the SPA is served from the same origin.

## Logging, secrets and monitoring

- Never put secrets, access tokens, passwords, cardholder data or sensitive customer content in ordinary application logs.
- Keep secrets in environment variables, never in code, fixtures or committed files. The setup scripts generate local secrets in the root `.env`.
- When observability is added, measure at least API response time and error rate, queue backlog, failed jobs, assessment completion time, scan execution time, scanner failure rate, agent heartbeat status, database connection usage, evidence upload failures and storage utilization.
- Alert on repeated authentication failures, cross-tenant access violations, scans outside approved scope, unusual administrative operations, critical vulnerability findings, queue processing failures, database availability issues, backup failures and agent credential revocations.

## Testing

| Suite (in `apps/backend`) | Groups from the plan |
| --- | --- |
| `tests/Unit` | Compliance, Risk, Assessment, Tenancy |
| `tests/Feature` | Authentication, Organizations, Evidence, Scanning, Reporting |
| `tests/Integration` | Database, Storage, Queues, ScannerAdapters |
| `tests/Security` | TenantIsolation, Authorization, SSRF, UploadSecurity, AgentSecurity |
| `tests/Performance` (later) | API, Queue |

- Backend tests use PHPUnit 12 and run against the PostgreSQL database `securescope_testing`. `phpunit.xml` forces it, and the base `TestCase` refuses to run against any database whose name does not end in `_testing`.
- Frontend tests use Vitest and live in `__tests__` folders.
- Agent tests use Go's standard `testing` package; CI runs them with `-race`.

Minimum acceptance tests. Add each one together with the feature it covers.

1. Organization A cannot access Organization B's records.
2. Organization switching cannot bypass membership checks.
3. An expired or revoked agent cannot submit results.
4. An unauthorized scan target is rejected.
5. Scanner redirects cannot reach prohibited internal networks.
6. Evidence approvals retain reviewer identity and history.
7. Framework versions cannot silently change existing assessments.
8. Failed queue jobs cannot create duplicate findings.
9. Risk acceptance requires authorization and an expiry policy.
10. Audit events cannot be silently overwritten through ordinary application APIs.

## Definition of Done

- [ ] The code is in the right module and layer, and the dependency rules hold.
- [ ] Tenant-owned data is scoped to the server-resolved organization, and a cross-tenant test covers the change.
- [ ] New endpoints have validation, an authorization policy, rate limiting, the standard envelope and error codes, and an entry in `openapi.yaml`.
- [ ] State-changing operations record the actor, organization, resource and decision history.
- [ ] Migrations follow the database rules: UUID keys, tenant-aware unique constraints, foreign keys and indexes.
- [ ] No secrets, tokens, cardholder data or PCI SSC standard text appear in code, tests, fixtures, logs or audit metadata.
- [ ] Tests are in the right suites, and every CI check passes locally (see [CONTRIBUTING.md](CONTRIBUTING.md#checks-before-a-pull-request)).
- [ ] The module `README.md`, `docs/` and ADRs are updated where behavior or architecture changed.
- [ ] Security-sensitive changes include the threat-model note described in [CONTRIBUTING.md](CONTRIBUTING.md#security-sensitive-changes).

## Implementation order

Build in this order. Deliverables and launch criteria are in [ROADMAP.md](ROADMAP.md).

| Days | Focus | Status |
| --- | --- | --- |
| 1–3 | Repository, Docker, backend, frontend | Current foundation |
| 4–5 | Authentication, organizations, RBAC | Next |
| 6–7 | Database isolation, tests | Planned |
| 8–10 | Framework data model and catalog | Planned |
| 11–12 | Assessment workflows | Planned |
| 13–14 | Evidence and dashboard | Planned |
| 15–16 | Asset inventory and scope | Planned |
| 17–18 | TLS and HTTP checks | Planned |
| 19–20 | Trivy and result normalization | Planned |
| 21 | Findings and remediation | Planned |
| 22–23 | Audit trail and reports | Planned |
| 24–25 | Tenant and scanner security tests | Planned |
| 26–27 | Documentation and API specs | Planned |
| 28 | Production-like Docker deployment | Planned |
| 29 | Demo and release preparation | Planned |
| 30 | GitHub release and public announcement (v0.1.0-alpha) | Planned |

## Conventions already in place

Backend (`apps/backend`):

- Modules live in `app/Modules/<Module>/` with the layers of the module contract, and every module has a `README.md`. Only Platform has code: the health check.
- Each module registers its own service provider in `bootstrap/providers.php`, and registers its API routes under `/api/v1` through the shared base provider `App\Shared\Infrastructure\Providers\ModuleServiceProvider`. The shared kernel is in `app/Shared/`.
- `GET /api/v1/health` checks the database and Redis. It returns 200 when every check passes and 503 when any fails.
- The response envelope, error codes, correlation IDs, rate limit and CORS policy under [API standards](#api-standards) are implemented.
- Pint enforces `declare(strict_types=1)`.
- Eloquent strict mode is on outside production. Destructive database commands are prohibited in production.
- Laravel Sanctum is not installed yet; it comes with the Identity milestone (days 4–5).

Database:

- The application role (default `securescope`) is a non-superuser that owns the `securescope` and `securescope_testing` databases. `infrastructure/postgres/init/01-create-app-role.sh` creates it, and CI runs the same script.

Frontend (`apps/frontend`):

- Structure: `src/app` (router, layouts, navigation), `src/modules/<module>`, `src/components/ui`, `src/services/api` and `src/types`.
- Only the `dashboard` module exists. It shows the API, database and Redis status.
- The navigation lists the planned sections as disabled "Planned" items.

Scanner agent (`services/scanner-agent`):

- The repository follows the plan's repository structure (`services/scanner-agent/`), not the `services/scanner/` path shown in the plan's agent section.
- Binary `securescope-agent` with the flags `-version` and `-check-config`.
- Configuration: `SECURESCOPE_API_URL` (required, HTTPS only, no credentials in the URL) and `SECURESCOPE_HEARTBEAT_INTERVAL` (default `60s`, allowed range 10 seconds to 1 hour).
- Registration, heartbeat and checks are not implemented.
- The module path `github.com/securescope/securescope/services/scanner-agent` is a placeholder until the public repository URL is known.

Tooling:

- Development topology (services, networks, ports): [ARCHITECTURE.md](ARCHITECTURE.md#development-topology). Setup and commands: [CONTRIBUTING.md](CONTRIBUTING.md).
- CI (`.github/workflows/ci.yml`) has three jobs. Backend: Pint, then PHPUnit against PostgreSQL 18 and Redis service containers, after running the PostgreSQL init script so tests use the non-superuser role. Frontend: lint, format check, unit tests, type check and build. Agent: `go vet`, `go test -race` and `go build`.
- Dependabot covers GitHub Actions, Composer, npm, Go modules, Dockerfiles and the Compose file.

Not built yet: authentication and MFA, organizations and tenancy, RBAC, Row-Level Security, the compliance engine, evidence, scanning, audit, reporting, billing, production images and deployment.

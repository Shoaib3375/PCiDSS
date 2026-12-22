# System architecture

SecureScope is an open-source PCI DSS compliance management and security assessment platform, licensed under the Apache License 2.0 and planned as both a self-hosted Community Edition and a managed Cloud Edition. One Laravel application, built as a modular monolith, holds the business logic; a Vue 3 single-page application provides the dashboard; scanning runs on separate, isolated infrastructure. This document covers the product areas and their boundaries, the target architecture, the technology choices and pinned versions, the Docker Compose development topology, network segmentation and observability. It condenses sections 1, 2, 3, 13 and 14 of the architecture plan (`work.md`) and notes where the repository differs from it.

**Status:** Implemented: the Docker Compose development environment (nginx, Vite dev server, PHP-FPM, a one-shot init container, queue worker, scheduler, PostgreSQL 18, Redis 8.6), the health check endpoint and CI. Planned: all product features (identity, tenancy, compliance, evidence, scanning, audit, reporting, billing), production images and deployment, object storage, the scanner worker and the monitoring stack.

Related: [ARCHITECTURE.md](../../ARCHITECTURE.md) (overview), [backend](BACKEND_ARCHITECTURE.md), [database](DATABASE_ARCHITECTURE.md), [tenancy](TENANCY_ARCHITECTURE.md), [security](SECURITY_ARCHITECTURE.md), [scanner](SCANNER_ARCHITECTURE.md), [ADRs](../adr/README.md).

## Product areas and boundaries

| Area | Scope |
| --- | --- |
| Compliance management | PCI DSS requirements, assessments, evidence, gap analysis, risk and remediation |
| Security assessment | Asset inventory, authorized security checks, vulnerability integrations and findings |
| SaaS platform | Organizations, subscriptions, permissions, tenant isolation, cloud hosting and platform administration |

| System | Responsibility |
| --- | --- |
| SecureScope Core | Business logic and workflows |
| Compliance Engine | Framework and assessment lifecycle |
| Assessment Engine | Technical checks and observations |
| Scanner Workers | Execute authorized scanning jobs |
| Agent | Collect approved endpoint configuration |
| SaaS Control Plane | Tenant provisioning and subscriptions |
| Evidence Storage | Secure evidence and report storage |

In the backend, the Assessment Engine is built from the Scanning and Findings modules; the Assessment module holds compliance assessment workflows ([BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md#modules) explains the naming).

Technical security observations and compliance assessment decisions stay separate. A scanner can report that MFA appears to be enabled; only an authorized assessment workflow can decide whether the applicable PCI DSS requirement is satisfied.

Engineering priorities, in order (`work.md` section 20): correctness and tenant isolation, working compliance workflows, useful security automation, commercial SaaS operations.

## Target architecture

The diagram shows the target, not a set of components that must be deployed separately on day one.

```text
Customers / security teams / auditors
                 |
Web dashboard · API clients · Go agents
                 |
Nginx · TLS · WAF · rate limiting
                 |
Laravel application (modular monolith)
   Identity & Tenancy   Compliance Engine    Assessment Engine   Evidence Manager
   Asset Inventory      Risk & Remediation   Audit & Reporting   Billing & SaaS
                 |
Asynchronous processing
   Redis queues · RabbitMQ when justified · scheduled jobs
                 |
PostgreSQL · Redis · object storage · isolated scanner workers
```

The application code is shared, and execution infrastructure (scanner workers, agents) is isolated from it. Architecture patterns:

- Modular monolith for core business logic, with domain-driven module boundaries ([ADR-001](../adr/0001-modular-monolith.md)). No microservices at the start; modules stay internally separated so they can be extracted later.
- Event-driven background processing.
- REST/JSON API for application communication, documented with OpenAPI.
- Separate Go scanner service.
- Object storage for evidence.
- Tenant-aware database design.
- Independent deployment configuration for Community and Cloud.

## Technology

| Layer | Choice | Version in the repository | Status |
| --- | --- | --- | --- |
| Backend | Laravel on PHP | Laravel 13, PHP 8.4 (`php:8.4-fpm-alpine`) | In use |
| Frontend | Vue, TypeScript, Vite, Pinia, Vue Router | Vue 3.5, TypeScript 6, Vite 8 | In use |
| UI framework | Tailwind CSS | 4 | In use |
| Frontend tooling | Node.js | 26 LTS (`node:26-alpine`) | In use |
| Database | PostgreSQL | 18 (`postgres:18-alpine`) | In use |
| Cache and queue | Redis with Laravel Queue | Redis 8.6 (`redis:8.6-alpine`) | In use |
| Messaging evolution | RabbitMQ | | Deferred ([ADR-014](../adr/0014-rabbitmq.md)) |
| Security agent | Go | Go 1.27 in CI, `go.mod` minimum 1.25 | Skeleton |
| API | REST/JSON, OpenAPI | `packages/api-contracts/openapi.yaml` | Health endpoint only |
| Authentication | Laravel Sanctum | | Not installed (Identity milestone) |
| MFA | TOTP, WebAuthn | | Planned |
| File storage | S3-compatible object storage | | Planned ([ADR-009](../adr/0009-s3-compatible-evidence-storage.md)) |
| Scanner integrations | Nmap, Trivy, OWASP ZAP | | Planned |
| Reverse proxy | nginx | 1.30 (`nginxinc/nginx-unprivileged:1.30-alpine`) | In use |
| Containers | Docker, Docker Compose | | Development only |
| CI/CD | GitHub Actions, Dependabot | | CI only, no deployment |
| Metrics, dashboards, logs | Prometheus, Grafana, Loki | | Deferred |
| Tracing | OpenTelemetry | | Planned |
| Testing | PHPUnit, Vitest | PHPUnit 12 | In use |

- `work.md` lists "PHPUnit / Pest"; the backend uses PHPUnit 12.
- The `work.md` Compose example uses `postgres:16`, `redis:7-alpine` and `nginx:stable` as illustrations. The versions above are the ones in use; PostgreSQL 18 was chosen for its native `uuidv7()` function ([ADR-004](../adr/0004-postgresql.md)).
- Laravel Queue with Redis is enough for the first release. RabbitMQ is a later addition for independent scanner workloads, integrations and high-volume event processing, and the project does not run two messaging systems without a clear reason ([ADR-007](../adr/0007-redis-queue-initially.md)).

## Development topology

Development runs entirely in Docker Compose. nginx is the only entry point, at `http://localhost:8088` (`APP_PORT`).

```text
Browser --> http://localhost:8088 --> nginx (non-root)
                                        |
         /api and /up over FastCGI <----+----> all other paths, HMR websocket
                    |                                    |
                    v                                    v
            backend (PHP-FPM)                  frontend (Vite dev server)
```

| Network | Services |
| --- | --- |
| `edge` | nginx, frontend, backend |
| `data` | backend, backend-init, queue-worker, scheduler, postgres, redis |

nginx and the frontend are not on the `data` network, so they cannot reach PostgreSQL or Redis.

| Container | Target role (`work.md` 13.1) | Development Compose today |
| --- | --- | --- |
| nginx | Reverse proxy | Only entry point; routes `/api` and `/up` to PHP-FPM over FastCGI and everything else, including the HMR websocket, to Vite; sends `X-Content-Type-Options`, `X-Frame-Options` and `Referrer-Policy` |
| backend | Laravel API | PHP-FPM |
| backend-init | Not in `work.md` | One-shot: `composer install` when `composer.lock` changes, then migrations |
| frontend | Vue production build | Vite dev server; no production build image yet |
| queue-worker | Background processing | `php artisan queue:listen` on Redis (`work.md` shows `queue:work`) |
| scheduler | Scheduled tasks | `php artisan schedule:work` |
| postgres | Primary database | PostgreSQL 18; data in `/var/lib/postgresql/18/docker` on a volume mounted at `/var/lib/postgresql`; published on `127.0.0.1:5434` (`FORWARD_DB_PORT`) |
| redis | Cache and queues | Redis 8.6 with a password; not published to the host |
| scanner-worker | Isolated scan execution | Deferred |
| minio | Local S3-compatible storage | Not used (see below) |
| prometheus, grafana, loki | Metrics, monitoring, log aggregation | Deferred |

MinIO, which `work.md` suggests for local storage, is no longer an option: its community edition stopped publishing images in October 2025, and the repository was archived upstream in 2026. The local S3-compatible store will be chosen at the evidence milestone ([ADR-009](../adr/0009-s3-compatible-evidence-storage.md)).

## Network segmentation

Target layout (`work.md` 13.2):

```text
Internet
   |
   v
Public Network
   |
   +-- Nginx
          |
          v
Application Network
          |
          +-- Laravel
          +-- PostgreSQL
          +-- Redis
          +-- RabbitMQ (future)
          |
          v
Worker Network
          |
          +-- Queue Workers
          +-- Scanner Workers
          |
          v
Restricted Scan Egress
```

The scanner environment must not have unrestricted access to the application database, internal management interfaces or cloud metadata endpoints. The development `edge` and `data` networks are a first step; the worker network and restricted egress come with the scanner worker.

## Deployment

The first release uses Docker Compose. Components are designed so they can move to managed infrastructure later without rewriting application logic. Deployment stages and the production hardening list are in [docs/deployment](../deployment/README.md); Kubernetes is deferred ([ADR-015](../adr/0015-kubernetes.md)).

## Observability

| Pillar | Tool | Status |
| --- | --- | --- |
| Metrics | Prometheus, with Grafana dashboards | Deferred |
| Logs | Loki | Deferred; containers log to stderr |
| Traces | OpenTelemetry | Planned |

In place today:

- Containers write logs to stderr.
- Every response carries an `X-Correlation-ID` header. The ID is added to Laravel Context, so it appears in log entries and propagates to queued jobs.
- `GET /api/v1/health` checks the database and Redis and returns 200 or 503 ([docs/api](../api/README.md)).

Application metrics to collect: API response time and error rate; queue backlog and failed background jobs; assessment completion time; scan execution time and scanner failure rate; agent heartbeat status; database connection usage; evidence upload failures; storage utilization.

Alerts to set up: repeated authentication failures; cross-tenant access violations; scanner execution outside approved scope; unusual administrative operations; critical vulnerability findings; queue processing failures; database availability issues; backup failures; agent credential revocation events.

Never put secrets, access tokens or sensitive customer content in ordinary application logs.

# SecureScope Architecture

A short overview of the SecureScope architecture. Detailed design documents are listed under [Further reading](#further-reading), and the rules that code must follow are in [WORKS.md](WORKS.md).

## Components

| Component | Responsibility | Status |
| --- | --- | --- |
| nginx | Reverse proxy and the only HTTP entry point; TLS, WAF and rate limiting in the target design | In Compose |
| Backend | Laravel modular monolith serving the REST API under `/api/v1` | In Compose (foundation only) |
| Frontend | Vue 3 single-page application | In Compose as the Vite dev server |
| Queue worker | Background jobs through Laravel Queue on Redis | In Compose |
| Scheduler | Scheduled tasks | In Compose |
| PostgreSQL | Primary database | In Compose |
| Redis | Cache and queues | In Compose |
| Object storage | S3-compatible storage for evidence, reports and scan results | Evidence milestone |
| Scanner workers | Isolated execution of authorized scans | Scanning milestones |
| Go agent | Optional collection of approved host configuration | Prototype skeleton |
| Observability | Prometheus metrics, Grafana dashboards, Loki logs, OpenTelemetry traces | Later |

## High-level view

The diagram shows the target architecture. Not every component needs its own deployment on day one.

```text
                Customers, security teams, auditors
                                 |
              Web dashboard, API clients, Go agents
                                 |
                  nginx: TLS, WAF, rate limiting
                                 |
  +------------ Laravel application (modular monolith) ------------+
  |  Identity & Tenancy              Compliance Engine             |
  |  Assessment Engine               Evidence Manager              |
  |  Asset Inventory                 Risk & Remediation            |
  |  Audit & Reporting               Billing & SaaS                |
  +----------------------------------------------------------------+
                                 |
        Asynchronous processing: Redis queues, scheduled jobs
           (RabbitMQ later, only when a workload justifies it)
                                 |
  PostgreSQL    Redis    Object storage    Isolated scanner workers
```

## Architecture pattern

- Modular monolith for core business logic, with domain-driven module boundaries. No microservices at the start; modules stay separated internally so they can be extracted later.
- Event-driven background processing through domain events, with a transactional outbox for important events.
- Versioned REST/JSON API under `/api/v1`, described in OpenAPI at [packages/api-contracts/openapi.yaml](packages/api-contracts/openapi.yaml).
- A separate Go service for the agent, and isolated workers for scan execution.
- Object storage for evidence files; PostgreSQL holds only their metadata.
- Tenant-aware database: a shared-schema model with organization-level isolation and PostgreSQL Row-Level Security as defense in depth.
- One application for Community and Cloud, with separate deployment configuration and entitlements.

## Technology

| Layer | Choice | Version or status |
| --- | --- | --- |
| Backend | Laravel on PHP | Laravel 13, PHP 8.4 (`php:8.4-fpm-alpine`) |
| Frontend | Vue with TypeScript, built with Vite | Vue 3.5, TypeScript 6, Vite 8 |
| Frontend state and routing | Pinia, Vue Router | Pinia 4, Vue Router 5 |
| Styling | Tailwind CSS | 4 |
| Database | PostgreSQL | 18 (`postgres:18-alpine`) |
| Cache and queue | Redis with Laravel Queue | Redis 8.6 (`redis:8.6-alpine`), password-protected |
| Reverse proxy | nginx stable, running as non-root | 1.30 (`nginxinc/nginx-unprivileged:1.30-alpine`) |
| Node.js | Containers and CI | 26 LTS (`node:26-alpine`) |
| Agent | Go | 1.27 in CI; `go.mod` minimum `go 1.25` |
| Testing | PHPUnit, Vitest, Go `testing` | PHPUnit 12, Vitest 5 |
| API | REST/JSON, OpenAPI | In place |
| Authentication | Laravel Sanctum; MFA with TOTP and WebAuthn | Planned, from days 4–5 |
| File storage | S3-compatible object storage | Planned, evidence milestone |
| Scanner integrations | TLS and HTTP checks, Trivy, OWASP ZAP (limited), Nmap | Planned; Nmap later |
| Messaging evolution | RabbitMQ | Later, only when justified |
| Containers | Docker, Docker Compose | In place for development |
| CI/CD | GitHub Actions, Dependabot | CI in place; deployment later |
| Observability | Prometheus, Grafana, Loki, OpenTelemetry | Later |

Differences from the architecture plan (`work.md`):

- PostgreSQL 18, Redis 8.6 and the unprivileged nginx 1.30 image replace `postgres:16`, `redis:7-alpine` and `nginx:stable` from the plan's illustrative Compose file. PostgreSQL 18 adds native `uuidv7()`.
- The plan proposed MinIO for local S3-compatible storage. The MinIO community edition stopped publishing images in October 2025 and its repository was archived in 2026, so the local store will be chosen at the evidence milestone. S3-compatible evidence storage remains the decision.
- The backend uses PHPUnit; the plan allowed PHPUnit or Pest.

## Development topology

Development runs in Docker Compose.

| Service | Role | Networks |
| --- | --- | --- |
| nginx | Reverse proxy and only HTTP entry point: `http://localhost:8088`, bound to 127.0.0.1 (`APP_PORT` in the root `.env`) | edge |
| frontend | Vite dev server | edge |
| backend | Laravel on PHP-FPM | edge, data |
| backend-init | One-shot: `composer install` when `composer.lock` changed, then migrations | data |
| queue-worker | `php artisan queue:listen` on Redis | data |
| scheduler | `php artisan schedule:work` | data |
| postgres | PostgreSQL, published on `127.0.0.1:5434` (`FORWARD_DB_PORT`) for GUI tools | data |
| redis | Redis with a password, not published | data |

```text
 browser --> 127.0.0.1:8088 --> nginx --+--> frontend (Vite dev server)  [edge]
                                        +--> backend (PHP-FPM)           [edge]

 backend, backend-init, queue-worker, scheduler --> postgres, redis      [data]
 database GUI tools --> 127.0.0.1:5434 --> postgres
```

- nginx and the frontend are only on the `edge` network, so they cannot reach PostgreSQL or Redis.
- Composer and npm dependencies used in containers live in the named volumes `backend-vendor` and `frontend-node-modules`. Installing them on the host is only for editor tooling.
- The queue worker runs `queue:listen` instead of the plan's `queue:work`, so code changes apply without restarting the worker.
- The plan's frontend container serves a production build. In development it runs the Vite dev server; production images and deployment are not built yet (day 28).
- Not yet in Compose: the scanner worker (`services/scan-worker/`), object storage, and Prometheus, Grafana and Loki. Each arrives with its milestone.
- The target production layout separates public, application, worker and restricted scan-egress networks. Scanners get no access to the application database, internal management interfaces or cloud metadata endpoints. See [SECURITY_ARCHITECTURE.md](docs/architecture/SECURITY_ARCHITECTURE.md).

## Further reading

| Document | Topic |
| --- | --- |
| [SYSTEM_ARCHITECTURE.md](docs/architecture/SYSTEM_ARCHITECTURE.md) | System context, components and boundaries |
| [BACKEND_ARCHITECTURE.md](docs/architecture/BACKEND_ARCHITECTURE.md) | Backend modules, layers and domain events |
| [DATABASE_ARCHITECTURE.md](docs/architecture/DATABASE_ARCHITECTURE.md) | PostgreSQL schemas, tables and data rules |
| [TENANCY_ARCHITECTURE.md](docs/architecture/TENANCY_ARCHITECTURE.md) | Tenant model and isolation |
| [SECURITY_ARCHITECTURE.md](docs/architecture/SECURITY_ARCHITECTURE.md) | Security layers and threat model |
| [SCANNER_ARCHITECTURE.md](docs/architecture/SCANNER_ARCHITECTURE.md) | Scan pipeline, safety controls and the Go agent |
| [docs/adr/README.md](docs/adr/README.md) | Architecture decision records |
| [openapi.yaml](packages/api-contracts/openapi.yaml) | API contract for `/api/v1` |

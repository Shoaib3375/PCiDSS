# Backend architecture

The backend in `apps/backend` is a Laravel 13 application on PHP 8.4, organized as a modular monolith: one deployable application whose code is split into business-domain modules with explicit boundaries, so that modules can be extracted later. This document lists the modules and their responsibilities, the dependency map and rules, the internal module layout, how modules register, the shared kernel and coding conventions, the planned domain event and transactional outbox design, and the test suites. It condenses section 4 of `work.md` and records the conventions the repository already follows.

**Status:** Implemented: the module directories (each with a `README.md`), the `ModuleServiceProvider` base class, the shared correlation-ID middleware and API exception renderer, and the Platform module's health check, which is the only module code so far. Planned: all other module code, domain events, the transactional outbox and Laravel Sanctum authentication (Identity milestone, days 4-5).

## Modules

| Module | Responsibility |
| --- | --- |
| Identity | Users, login, MFA, sessions |
| Tenancy | Organizations, workspaces, membership |
| Platform | SaaS administration and configuration; system health check |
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

`work.md` uses "Assessment" in two senses. Sections 1 and 2 and the dependency map below use it for the security assessment area (technical checks and observations); the module table uses it for compliance assessment workflows and reviews. This repository follows the module table: the Assessment module handles compliance assessment workflows, and the security "Assessment Engine" is built from the Scanning and Findings modules, with Assets providing inventory and scope.

## Dependency map

```text
                    APPLICATION
                         |
       +-----------------+-----------------+
       |                 |                 |
    Identity           Tenancy          Platform
       |                 |                 |
       +-----------------+-----------------+
                         |
                  CORE DOMAINS
                         |
       +-----------------+-----------------+
       |                 |                 |
   Compliance        Assessment          Assets
       |                 |                 |
   Framework           Scanning         Inventory
   Requirements        Scan Jobs        Ownership
   Assessments         Observations      Scope
   Reviews             Findings
       |                 |
       +--------+--------+
                |
          SHARED DOMAINS
                |
       +--------+---------+
       |        |         |
    Evidence   Risk      Audit
       |        |         |
       +--------+---------+
                |
         REPORTING & BILLING
```

In this map, the "Assessment" branch is the security assessment area. The map does not draw Remediation or Integration; Remediation sits with Risk in the shared domains (the `governance` schema holds both), and `work.md` does not place Integration.

## Module layout

Each module lives in `apps/backend/app/Modules/<Module>/` and has a `README.md`. Code inside a module is organized in layers (`work.md` 4.1):

| Layer | Directories |
| --- | --- |
| `Domain/` | `Models/`, `Events/`, `Enums/`, `Exceptions/`, `Services/` |
| `Application/` | `Actions/`, `DTOs/`, `Queries/`, `Handlers/` |
| `Infrastructure/` | `Persistence/`, `Integrations/`, `Providers/` |
| `Presentation/` | `Http/Controllers/`, `Http/Requests/`, `Http/Resources/`, `Policies/` |

Not every module needs every directory; keep the structure proportional to the module's complexity. Tests are grouped by suite rather than per module (see [Tests](#tests)).

## Dependency rules

1. Domain logic does not depend on HTTP controllers.
2. Modules communicate through explicit application contracts or domain events.
3. A module does not query another module's internal tables.
4. Tenant authorization is enforced in application services and at data-access boundaries.
5. External scanning tools are never invoked from HTTP controllers.
6. Critical business events are persisted reliably (see the outbox below).

## Module registration

A module with code has a service provider, by convention in `Infrastructure/Providers/`, that extends `App\Shared\Infrastructure\Providers\ModuleServiceProvider` and is listed in `bootstrap/providers.php`. The base class registers the module's API routes under `/api/v1` with the `api` middleware group.

## Platform module

Platform contains the health check, which is the reference example of the layering:

```text
app/Modules/Platform/
├── Domain/Health/              HealthCheck interface, HealthStatus enum,
│                               SystemHealth value object
├── Application/Queries/        CheckSystemHealth
├── Infrastructure/Health/      database and Redis checks
├── Infrastructure/Providers/   PlatformServiceProvider
└── Presentation/Http/          controller and routes
```

The domain layer defines the check contract and result types, the application query runs the checks, the infrastructure layer implements them for PostgreSQL and Redis, and the presentation layer exposes the result as `GET /api/v1/health` with status 200 or 503.

## Shared kernel

`apps/backend/app/Shared` holds code that every module uses:

- **Correlation-ID middleware:** sets `X-Correlation-ID` on every response. A client-supplied value is accepted only if it is a valid UUID; otherwise a UUIDv7 is generated. The ID is added to Laravel Context, so it appears in logs and propagates to queued jobs.
- **API exception renderer:** renders every API error in the standard error envelope with a stable error code ([docs/api](../api/README.md)).
- **`ModuleServiceProvider`:** the base class for module service providers, in `App\Shared\Infrastructure\Providers`.

## Conventions

- Every PHP file starts with `declare(strict_types=1)`; Pint enforces it, and CI runs Pint.
- Eloquent strict mode is enabled outside production.
- Destructive database commands are prohibited in production.
- Success responses use `{"data": ..., "meta": {...}}` and errors use `{"error": {...}}` with the codes listed in [docs/api](../api/README.md). 5xx responses hide exception details unless `APP_DEBUG=true`.
- The `api` rate limiter allows 120 requests per minute per authenticated user or client IP. The health route is exempt, so a Redis outage (where the limiter stores its counters) still returns 503 instead of 500.
- CORS is closed by default (`CORS_ALLOWED_ORIGINS` is empty) because the SPA is served from the same origin.
- Logs go to stderr in containers.
- Laravel Sanctum is not installed yet. It arrives with the Identity module, which also replaces the default `users` table design.

## Domain events and outbox (planned)

Domain events connect workflows without coupling modules:

```text
AssessmentSubmitted
       |
       +----> Assessment Review Queue
       |
       +----> Audit Event
       |
       +----> Notification Service

ScanCompleted
       |
       +----> Finding Processor
       |
       +----> Compliance Evidence Mapper
       |
       +----> Risk Engine
       |
       +----> Audit Event
```

Important events go through a transactional outbox, so an event is not lost when the database transaction commits but publishing fails:

```text
Database Transaction
    |
    +-- Save business record
    |
    +-- Save outbox event
             |
         Commit
             |
       Outbox Publisher
             |
         Message Queue
             |
       Idempotent Consumer
```

## Tests

- PHPUnit 12 runs the suites in `apps/backend/tests`: `Unit`, `Feature`, `Integration` and `Security`. A `Performance` suite comes later. Tests are grouped by suite (`work.md` section 16) instead of in the per-module `Tests/` directory shown in `work.md` 4.1.
- Within the suites, `work.md` plans groups such as `Unit/Compliance`, `Feature/Authentication`, `Integration/ScannerAdapters` and `Security/TenantIsolation`.
- Tests run against the `securescope_testing` database. `phpunit.xml` forces it, and the base `TestCase` refuses to run against a database whose name does not end in `_testing`.
- CI runs Pint and PHPUnit with PostgreSQL 18 and Redis 8.6 service containers.

# SecureScope backend

Laravel 13 API (PHP 8.4) for SecureScope, organized as a modular monolith.
Run it through the Docker Compose stack at the repository root; see the
[root README](../../README.md) for setup.

## Layout

| Path | Contents |
| ---- | -------- |
| `app/Modules/<Module>/` | Business modules, each with `Domain`, `Application`, `Infrastructure` and `Presentation` layers as needed. See [app/Modules/README.md](app/Modules/README.md). |
| `app/Shared/` | Cross-cutting code: correlation IDs, API error rendering, the base module service provider. |
| `bootstrap/app.php` | Middleware and exception rendering setup. |
| `bootstrap/providers.php` | Service providers, including one per module. |
| `tests/` | Test suites: `Unit`, `Feature`, `Integration`, `Security`. |

Rules for module boundaries, tenant isolation and API conventions are in
[WORKS.md](../../WORKS.md) and
[docs/architecture/BACKEND_ARCHITECTURE.md](../../docs/architecture/BACKEND_ARCHITECTURE.md).

## Commands

Run these from the repository root while the stack is up.

| Task | Command |
| ---- | ------- |
| Run all tests | `docker compose exec backend php artisan test` |
| Run one suite | `docker compose exec backend php artisan test --testsuite=Security` |
| Check code style | `docker compose exec backend ./vendor/bin/pint --test` |
| Fix code style | `docker compose exec backend ./vendor/bin/pint` |
| Run migrations | `docker compose exec backend php artisan migrate` |
| Open a shell | `docker compose exec backend sh` |
| Follow logs | `docker compose logs -f backend queue-worker` |

Tests use the `securescope_testing` database. `phpunit.xml` forces that name,
and `tests/TestCase.php` refuses to run against any database whose name does
not end in `_testing`.

## API

- Base path: `/api/v1`. Routes are registered by module service providers.
- `GET /api/v1/health` checks PostgreSQL and Redis. It returns 200 when every
  check passes and 503 otherwise.
- Every response has an `X-Correlation-ID` header, and errors use the envelope
  `{"error": {"code", "message", "details", "correlation_id"}}`.
- The contract is in [packages/api-contracts/openapi.yaml](../../packages/api-contracts/openapi.yaml).

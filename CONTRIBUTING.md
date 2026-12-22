# Contributing to SecureScope

SecureScope accepts code, tests, documentation and issue reports. Before you start, read:

- [MISSION.md](MISSION.md) for the product scope and its boundaries.
- [ARCHITECTURE.md](ARCHITECTURE.md) for the system overview.
- [WORKS.md](WORKS.md) for the implementation rules. They apply to human contributors and AI coding agents alike.

Everyone who takes part follows the [Code of Conduct](CODE_OF_CONDUCT.md).

## Prerequisites

- Docker Desktop, or Docker Engine with the Compose v2 plugin (`docker compose`)
- Git
- Optional: Make, on Linux or macOS
- Optional, for editor tooling on the host: PHP 8.4 with Composer, Node.js 26 and Go 1.27. Go is also needed for agent work, because the agent checks run on the host.

## First-time setup

1. Clone the repository and open a terminal in its root directory.
2. Run the setup script:
   - Linux/macOS: `./scripts/setup.sh`
   - Windows: `powershell -ExecutionPolicy Bypass -File scripts/setup.ps1`

   The script creates the root `.env` from `.env.example` and generates `APP_KEY`, `DB_PASSWORD`, `REDIS_PASSWORD` and `POSTGRES_PASSWORD` when they are empty. It never overwrites existing values.
3. Build and start the stack with `docker compose up -d --build`. The first start takes a few minutes while images build and dependencies install.
4. Open http://localhost:8088. The health check at http://localhost:8088/api/v1/health returns 200 when the database and Redis checks pass, and 503 when any check fails.

| Address | Purpose | Setting in `.env` |
| --- | --- | --- |
| `http://localhost:8088` | Application through nginx, bound to 127.0.0.1 | `APP_PORT` |
| `127.0.0.1:5434` | PostgreSQL, for database GUI tools | `FORWARD_DB_PORT` |

Redis is not published to the host.

Dependencies used inside the containers live in the named volumes `backend-vendor` (Composer) and `frontend-node-modules` (npm). Running `composer install` or `npm install` on the host is only for editor tooling. The one-shot `backend-init` service runs `composer install` when `composer.lock` has changed, then runs the migrations.

## Daily commands

Make targets work on Linux, macOS and in CI. On Windows, or without Make, run the raw commands from the repository root.

| Make target | Raw command | Purpose |
| --- | --- | --- |
| `make setup` | `./scripts/setup.sh`; on Windows `powershell -ExecutionPolicy Bypass -File scripts/setup.ps1` | Create `.env` and generate secrets |
| `make up` | `docker compose up -d` | Start the stack |
| `make down` | `docker compose down` | Stop the stack; add `-v` to also delete the data volumes |
| `make logs` | `docker compose logs -f` | Follow service logs |
| `make ps` | `docker compose ps` | Show service status |
| `make shell` | `docker compose exec backend sh` | Open a shell in the backend container |
| `make migrate` | `docker compose exec backend php artisan migrate` | Run database migrations |
| `make test-backend` | `docker compose exec backend php artisan test` | Backend tests (PHPUnit) |
| `make test-frontend` | `docker compose exec frontend npm run test:unit -- --run` | Frontend unit tests (Vitest) |
| `make test-agent` | `cd services/scanner-agent`, then `go vet ./...` and `go test ./...` | Agent checks, on the host |
| `make test` | The three test commands above | All tests |
| `make lint` | The style, lint and type-check commands in [Checks before a pull request](#checks-before-a-pull-request) | Static checks |

To apply fixes instead of only checking:

- Backend style: `docker compose exec backend ./vendor/bin/pint` (without `--test`)
- Frontend lint and formatting: `docker compose exec frontend npm run lint-fix` and `docker compose exec frontend npm run format`

## Repository layout

- `apps/backend/`: Laravel 13 API on PHP 8.4, organized as modules in `app/Modules/`
- `apps/frontend/`: Vue 3 and TypeScript single-page application
- `services/scanner-agent/`: Go agent (optional prototype); `services/scan-worker/` and `services/report-worker/` are placeholders
- `packages/api-contracts/openapi.yaml`: OpenAPI contract; `packages/event-contracts/` and `packages/scanner-contracts/` are placeholders
- `infrastructure/`: nginx configuration, the PostgreSQL init script and placeholder directories
- `docs/`: architecture, ADRs, API, database, security, compliance and deployment documentation
- `scripts/`: setup scripts
- `.github/`: CI workflow and Dependabot configuration

[WORKS.md](WORKS.md#repository-map) shows where new code belongs.

## Branches and commits

- Branch from `main` and open pull requests against `main`.
- Name branches `<type>/<short-description>` with a commit type from the list below, for example `feat/organization-invitations` or `fix/health-check-redis-timeout`.
- Write commit messages in the [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) format: `<type>(<scope>): <summary>`.
  - Types: `feat`, `fix`, `docs`, `test`, `refactor`, `perf`, `build`, `ci`, `chore`, `revert`.
  - Scope: a module name in lowercase (`tenancy`, `evidence`) or an area (`backend`, `frontend`, `agent`, `infra`, `docs`).
  - Mark breaking changes with `!` after the type or scope, or with a `BREAKING CHANGE:` footer.
  - Example: `feat(tenancy): verify membership when switching organizations`
- Keep each pull request to one logical change, and link the issue it addresses.

## Adding a backend module

Modules live in `apps/backend/app/Modules/<Name>/`. The Platform module, which provides the health check, is the working example.

1. Create `apps/backend/app/Modules/<Name>/` with only the layer folders the module needs (`Domain`, `Application`, `Infrastructure`, `Presentation`) and a `README.md` that states the module's responsibility.
2. Add a service provider for the module, for example `Infrastructure/Providers/<Name>ServiceProvider.php`, that extends `App\Shared\Infrastructure\Providers\ModuleServiceProvider`. Register the module's API routes through it so they are served under `/api/v1`.
3. Register the provider in `apps/backend/bootstrap/providers.php`.
4. Put tests in the matching suites under `apps/backend/tests/` (`Unit`, `Feature`, `Integration`, `Security`), not inside the module.
5. Follow the module contract and dependency rules in [WORKS.md](WORKS.md#module-contract).

## Checks before a pull request

Run the same checks as CI:

```sh
docker compose exec backend ./vendor/bin/pint --test
docker compose exec backend php artisan test
docker compose exec frontend npm run lint
docker compose exec frontend npm run format:check
docker compose exec frontend npm run type-check
docker compose exec frontend npm run test:unit -- --run
```

If you changed the agent, also run:

```sh
cd services/scanner-agent
go vet ./...
go test ./...
```

Backend tests use the `securescope_testing` database. The base test case refuses to run against any database whose name does not end in `_testing`. CI (`.github/workflows/ci.yml`) also builds the frontend and runs `go test -race` and `go build` for the agent.

Also:

- Update `packages/api-contracts/openapi.yaml` when you add or change an endpoint.
- Update the module `README.md` and `docs/` when behavior or structure changes.
- Check your change against the [Definition of Done](WORKS.md#definition-of-done).

## Security-sensitive changes

Changes to authentication, authorization, tenancy, Row-Level Security, evidence handling, scanning, the agent, audit logging, secrets handling or dependencies need extra care. Pull requests that touch these areas must:

- Include tenant isolation tests showing that one organization cannot read or change another organization's data through the changed code.
- Keep secrets out of code, fixtures, logs and test output. Configuration comes from environment variables. Never use real cardholder data, even in tests.
- Add a short threat-model note to the pull request description: what could go wrong, which threat in [SECURITY_ARCHITECTURE.md](docs/architecture/SECURITY_ARCHITECTURE.md) it relates to, and how the change mitigates it.

## Reporting vulnerabilities

Do not open public issues for vulnerabilities. Follow [SECURITY.md](SECURITY.md).

## Architecture decisions

Significant technical decisions are recorded as Architecture Decision Records (ADRs) in [docs/adr/](docs/adr/README.md). If a change introduces or reverses an architectural decision, such as a new infrastructure component or a change to module boundaries, tenancy or the data model, add or update an ADR in the same pull request, using the format described in `docs/adr/README.md`. Code alone should not change the architecture.

## License

SecureScope is licensed under the [Apache License 2.0](LICENSE). As section 5 of the license states, any contribution you intentionally submit for inclusion is provided under the terms of the Apache License 2.0, without any additional terms or conditions, unless you explicitly state otherwise.

# SecureScope frontend

Vue 3 + TypeScript single-page application for SecureScope, built with Vite,
Tailwind CSS 4, Pinia and Vue Router. In development it runs as the `frontend`
service of the Docker Compose stack at the repository root, behind nginx at
http://localhost:8088. See the [root README](../../README.md) for setup.

## Layout

| Path | Contents |
| ---- | -------- |
| `src/app/` | Application shell: router, layouts, navigation, global styles. |
| `src/modules/<module>/` | Product areas (dashboard now; compliance, assessments, evidence and others later), each with its own `api/`, `components/`, `composables/` and `views/`. |
| `src/components/ui/` | Shared presentational components. |
| `src/services/api/` | API client: envelope parsing, `ApiError`, correlation IDs. |
| `src/types/` | Shared types (API envelopes, router metadata). |

Tests live next to the code in `__tests__` folders.

## Commands

Run these from the repository root while the stack is up.

| Task | Command |
| ---- | ------- |
| Unit tests | `docker compose exec frontend npm run test:unit -- --run` |
| Lint (oxlint + ESLint) | `docker compose exec frontend npm run lint` |
| Apply lint fixes | `docker compose exec frontend npm run lint-fix` |
| Check formatting | `docker compose exec frontend npm run format:check` |
| Format | `docker compose exec frontend npm run format` |
| Type-check | `docker compose exec frontend npm run type-check` |
| Production build | `docker compose exec frontend npm run build` |

To run Vite on the host instead (Node.js 26 LTS), use `npm ci` and `npm run dev`
in this directory. API calls to `/api` are proxied to `http://localhost:8088`,
so the Compose stack must be running. Override the target with
`VITE_API_PROXY_TARGET`.

## API access

`src/services/api/client.ts` calls the backend at `/api/v1` on the same origin.
It returns the success envelope (`{"data": ...}`) and throws `ApiError` with the
error code, message and correlation ID from the error envelope.

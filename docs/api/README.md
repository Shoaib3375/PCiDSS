# API

The SecureScope backend exposes a versioned REST/JSON API under `/api/v1`. This page describes the conventions every endpoint follows and lists the planned endpoint groups. The machine-readable contract is the OpenAPI document [packages/api-contracts/openapi.yaml](../../packages/api-contracts/openapi.yaml).

**Status:** One endpoint exists: `GET /api/v1/health`. The envelope, error codes, correlation IDs and rate limiting are implemented. Pagination, filtering, sorting and idempotency are planned conventions.

## Versioning

- Every endpoint is under `/api/v1`; in development the full base URL is `http://localhost:8088/api/v1`.
- Modules register their routes there through `ModuleServiceProvider`, with the `api` middleware group.
- Incompatible changes go into a new version instead of changing `/api/v1` in place.
- The SPA calls the API from the same origin. CORS is closed by default (`CORS_ALLOWED_ORIGINS` is empty).

## Envelope

Success responses wrap the payload in `data`. `meta` is optional and carries pagination information:

```json
{ "data": {}, "meta": {} }
```

Errors use one shape. `details` is optional; validation errors list the invalid fields in `details.fields`:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "...",
    "details": { "fields": {} },
    "correlation_id": "..."
  }
}
```

## Error codes

| Code | HTTP status |
| --- | --- |
| `validation_failed` | 422 |
| `unauthenticated` | 401 |
| `forbidden` | 403 |
| `not_found` | 404 |
| `method_not_allowed` | 405 |
| `too_many_requests` | 429 |
| `http_error` | Any other 4xx or 5xx HTTP exception |
| `server_error` | 500 |

5xx responses never include exception messages or stack traces unless `APP_DEBUG=true`. The standard 4xx codes use fixed messages, so internal details such as model class names are not exposed.

## Correlation IDs

Every response has an `X-Correlation-ID` header, and error bodies repeat it as `correlation_id`. Clients may send their own `X-Correlation-ID`; the backend accepts it only if it is a valid UUID and otherwise generates a UUIDv7. The ID is stored in Laravel Context, so it appears in logs and travels with queued jobs.

## Rate limiting

The `api` limiter allows 120 requests per minute per authenticated user or client IP. Requests over the limit get status 429 with the code `too_many_requests`. `GET /api/v1/health` is exempt, because the limiter stores its counters in Redis and a Redis outage must still be reported as 503.

## Health

`GET /api/v1/health` checks the database and Redis. It returns 200 when every check passes and 503 when any check fails, with `Cache-Control: no-store`. Each status is `pass` or `fail`:

```json
{ "data": { "status": "pass", "checks": { "database": "pass", "redis": "pass" } } }
```

## Planned conventions

- Pagination (with page information in `meta`), filtering and sorting on list endpoints.
- Idempotency for important write operations.
- Request validation and authorization policies on every endpoint.
- An OpenAPI description of every endpoint in `packages/api-contracts/openapi.yaml`.
- State-changing operations record the actor, organization, resource and decision history.

## Planned endpoint groups

Paths are relative to `/api/v1` (`work.md` section 12):

- **Authentication:** `/auth/register`, `/auth/login`, `/auth/logout`, `/auth/mfa/challenge`, `/auth/mfa/verify`, `/auth/mfa/enable`, `/auth/mfa/disable`, `/auth/me`
- **Organizations and tenancy:** `/organizations`, `/organizations/{organization}` with its `/members` and `/invitations`, `/workspaces`, `/projects`
- **Compliance:** `/frameworks`, `/frameworks/{framework}/versions`, `/requirements`, `/assessments`, `/assessments/{assessment}/responses/{requirement}`, and the `submit`, `review` and `close` actions on an assessment
- **Evidence:** `/evidence`, `/evidence/uploads`, `/evidence/uploads/{upload}/complete`, `/evidence/{evidence}/review`, `/evidence/{evidence}/download`
- **Security assessment:** `/assets`, `/scan-authorizations`, `/scans`, `/findings`, `/findings/{finding}/remediation`, `/remediation/{task}/verify`
- **Reporting and audit:** `/reports/compliance` and `/reports/security` (each with `/export`), `/audit-events`

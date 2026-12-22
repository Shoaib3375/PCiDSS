# Platform module

- **Responsibility:** SaaS administration and platform configuration, and the API health check.
- **Status:** health check implemented; administration features are planned.

## Health check

`GET /api/v1/health` runs every service tagged `platform.health_checks`
(`HealthCheck::TAG`) and returns 200 when all pass or 503 when any fails.
Failure details are logged, never returned to the client.

| Layer | Code |
| ----- | ---- |
| Domain | `Domain/Health`: `HealthCheck` interface, `HealthStatus` enum, `SystemHealth` value object |
| Application | `Application/Queries/CheckSystemHealth` |
| Infrastructure | `Infrastructure/Health`: database and Redis checks; `Infrastructure/Providers/PlatformServiceProvider` |
| Presentation | `Presentation/Http`: `HealthController`, `SystemHealthResource`, `routes.php` |

Another module can add a check by implementing `HealthCheck` and tagging the
class with `HealthCheck::TAG` in its service provider.

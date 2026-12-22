# Infrastructure

Environment configuration for SecureScope. Dockerfiles live next to the code
they build (`apps/backend/Dockerfile`, `apps/frontend/Dockerfile`), so each
build context stays self-contained.

| Directory | Contents | Status |
| --------- | -------- | ------ |
| [nginx/](nginx/) | Development reverse proxy (`default.conf`) used by `docker-compose.yml` | In use |
| [postgres/](postgres/) | `init/01-create-app-role.sh`: creates the non-superuser application role and databases | In use (Compose and CI) |
| [docker/](docker/README.md) | Shared container configuration | Placeholder |
| [redis/](redis/README.md) | Redis configuration beyond the Compose defaults | Placeholder |
| [storage/](storage/README.md) | S3-compatible object storage for evidence and reports | Evidence milestone |
| [monitoring/](monitoring/README.md) | Prometheus, Grafana, Loki and OpenTelemetry configuration | Later |
| [deployment/](deployment/README.md) | Production-like deployment (images, TLS, secrets, backups) | Day 28 |

See [docs/deployment/README.md](../docs/deployment/README.md) for the
deployment evolution and the production hardening still to do.
